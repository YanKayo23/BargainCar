<?php

namespace App\Controllers;

use App\Models\LojaModel;
use CodeIgniter\HTTP\RedirectResponse;
use CodeIgniter\Database\Exceptions\DatabaseException;
use RuntimeException;
use Throwable;

class LojasController extends BaseController
{
    public function criar(): string|RedirectResponse
    {
        $usuarioId = session()->get('usuario_id');

        if (! $usuarioId) {
            return redirect()->to('/login');
        }

        $lojaModel = new LojaModel();

        // O soft delete ignora lojas arquivadas
        $lojaAtiva = $lojaModel
            ->where('usuario_id', $usuarioId)
            ->first();

        if ($lojaAtiva) {
            return redirect()->to('/')
                ->with(
                    'erro',
                    'Você já possui uma loja ativa. '
                        . 'Para criar outra, primeiro desative a atual.'
                );
        }

        return view('lojas/CriarLoja');
    }

    public function salvar(): RedirectResponse
    {
        $usuarioId = session()->get('usuario_id');

        if (! $usuarioId) {
            return redirect()->to('/login');
        }

        $db = db_connect();
        $lojaModel = new LojaModel($db);

        // Impede mais de uma loja ativa
        if ($lojaModel->where('usuario_id', $usuarioId)->first()) {
            return redirect()->to('/')
                ->with(
                    'erro',
                    'Você já possui uma loja ativa.'
                );
        }

        // Recebe e normaliza os dados
        $cnpj = preg_replace(
            '/\D/',
            '',
            (string) $this->request->getPost('cnpj')
        );

        $dados = [
            'nome_empresa' => trim(
                (string) $this->request->getPost('nome_empresa')
            ),
            'cidade_id' => $this->request->getPost('cidade_id'),
            'contato' => trim(
                (string) $this->request->getPost('contato')
            ),
            'cnpj' => $cnpj === '' ? null : $cnpj,
        ];

        // Regras de validação
        $regras = [
            'nome_empresa' => [
                'label' => 'Nome da empresa',
                'rules' => 'required|max_length[150]',
                'errors' => [
                    'required' => 'Informe o nome da empresa.',
                    'max_length' => 'O nome da empresa deve ter no máximo 150 caracteres.',
                ],
            ],

            'cidade_id' => [
                'label' => 'Cidade',
                'rules' => 'required|is_not_unique[cidades.codigo_ibge]',
                'errors' => [
                    'required' => 'Selecione uma cidade da lista.',
                    'is_not_unique' => 'A cidade selecionada não foi encontrada.',
                ],
            ],

            'contato' => [
                'label' => 'Contato da loja',
                'rules' => 'required|max_length[30]',
                'errors' => [
                    'required' => 'Informe o contato da loja.',
                    'max_length' => 'O contato deve ter no máximo 30 caracteres.',
                ],
            ],

            'cnpj' => [
                'label' => 'CNPJ',
                'rules' => 'permit_empty|exact_length[14]|cnpjValido|is_unique[lojas.cnpj]',
                'errors' => [
                    'exact_length' => 'O CNPJ deve conter exatamente 14 dígitos.',
                    'cnpjValido' => 'O CNPJ informado é inválido.',
                    'is_unique' => 'Este CNPJ já está cadastrado em outra loja.',
                ],
            ],
        ];

        if (! $this->validateData($dados, $regras)) {
            return redirect()->back()
                ->withInput()
                ->with('erros', $this->validator->getErrors());
        }

        $dadosValidados = $this->validator->getValidated();

        // O responsável é identificado pela sessão
        $dadosValidados['usuario_id'] = $usuarioId;
        $dadosValidados['cnpj'] = $dados['cnpj'];

        $formatos = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
        $arquivos = [];
        $erros = [];
        foreach (['foto_perfil' => 'Foto de perfil', 'foto_capa' => 'Foto de fundo'] as $campo => $rotulo) {
            $arquivo = $this->request->getFile($campo);
            if ($arquivo === null || $arquivo->getError() === UPLOAD_ERR_NO_FILE) {
                continue;
            }

            $tipo = $arquivo->isValid() ? $arquivo->getMimeType() : '';
            if (!isset($formatos[$tipo]) || $arquivo->getSize() > 5 * 1024 * 1024
                || (@getimagesize($arquivo->getTempName())['mime'] ?? null) !== $tipo) {
                $erros[$campo] = $rotulo . ': envie uma imagem JPG, PNG ou WebP de até 5 MB.';
                continue;
            }

            $arquivos[$campo] = [$arquivo, $formatos[$tipo]];
        }

        if ($erros) {
            return redirect()->back()->withInput()->with('erros', $erros);
        }

        $novos = [];
        $pastaCriada = null;
        $confirmada = false;
        try {
            if (!$db->transException(true)->transBegin()) {
                throw new RuntimeException('Não foi possível iniciar a transação.');
            }
            try {
                $lojaId = $lojaModel->insert($dadosValidados);

                if ($lojaId === false) {
                    return redirect()->back()
                        ->withInput()
                        ->with('erros', $lojaModel->errors() ?: [
                            'geral' => 'Não foi possível cadastrar a loja.',
                        ]);
                }

                if ($arquivos) {
                    $prefixo = 'uploads/lojas/' . (int) $lojaId . '/';
                    $pasta = FCPATH . $prefixo;
                    if (!is_dir($pasta)) {
                        if (!mkdir($pasta, 0755, true)) {
                            throw new RuntimeException('Não foi possível criar a pasta de imagens.');
                        }
                        $pastaCriada = $pasta;
                    }

                    foreach ($arquivos as $campo => [$arquivo, $extensao]) {
                        $nome = bin2hex(random_bytes(16)) . '.' . $extensao;
                        if (!$arquivo->move($pasta, $nome)) {
                            throw new RuntimeException('Não foi possível salvar uma imagem da loja.');
                        }
                        $novos[$campo] = $prefixo . $arquivo->getName();
                    }

                    if ($lojaModel->update($lojaId, $novos) === false) {
                        throw new RuntimeException('Não foi possível vincular as imagens à loja.');
                    }
                }

                if (!$db->transStatus() || !$db->transCommit()) {
                    throw new RuntimeException('Não foi possível confirmar o cadastro.');
                }
                $confirmada = true;
            } finally {
                if (!$confirmada) {
                    $db->transRollback();
                    foreach ($novos as $caminho) {
                        @unlink(FCPATH . $caminho);
                    }
                    if ($pastaCriada !== null) {
                        @rmdir($pastaCriada);
                    }
                }
            }
        } catch (DatabaseException $e) {
            // Trata possíveis duplicidades sem mostrar SQL ao usuário
            log_message('error', 'Erro ao cadastrar loja: {erro}', [
                'erro' => $e->getMessage(),
            ]);

            // Verifica se outra requisição criou uma loja ativa
            if (
                $lojaModel->where('usuario_id', $usuarioId)->first()
            ) {
                return redirect()->back()
                    ->withInput()
                    ->with(
                        'erro',
                        'Você já possui uma loja ativa.'
                    );
            }

            // Verifica se o CNPJ passou a estar em uso
            if (
                $dados['cnpj'] !== null
                && $lojaModel->withDeleted()
                ->where('cnpj', $dados['cnpj'])
                ->first()
            ) {
                return redirect()->back()
                    ->withInput()
                    ->with(
                        'erro',
                        'Este CNPJ já está cadastrado em outra loja.'
                    );
            }

            return redirect()->back()
                ->withInput()
                ->with(
                    'erro',
                    'Não foi possível cadastrar a loja. Tente novamente.'
                );
        } catch (Throwable $e) {
            log_message('error', 'Falha ao cadastrar loja: {erro}', ['erro' => $e->getMessage()]);

            return redirect()->back()->withInput()
                ->with('erro', 'Não foi possível cadastrar a loja. Selecione novamente as imagens.');
        }

        return redirect()->to('/')
            ->with('sucesso', 'Loja cadastrada com sucesso!');
    }


    // Desativa a loja e arquiva SOMENTE seus anúncios empresariais.
    public function desativar(int $id): RedirectResponse
    {
        $usuarioId = (int) session()->get('usuario_id');
        if ($usuarioId <= 0) {
            return redirect()->to(site_url('login'));
        }

        $loja = (new LojaModel())->where('id', $id)
            ->where('usuario_id', $usuarioId)->first();
        if (! $loja) {
            return redirect()->to(site_url('meu-perfil'))
                ->with('erro', 'Loja ativa não encontrada ou acesso não permitido.');
        }

        $db = db_connect();
        $db->transBegin();
        try {
            if (!$db->query('SELECT id FROM lojas WHERE id = ? AND usuario_id = ? AND deleted_at IS NULL FOR UPDATE', [$id, $usuarioId])->getRowArray()) throw new \RuntimeException('Loja indisponível.');
            $agora = date('Y-m-d H:i:s');
            // Não modifica anúncios pessoais nem anúncios de outras lojas.
            $db->table('anuncios')
                ->where('loja_id', $id)
                ->where('tipo_anunciante', 'loja')
                ->where('deleted_at', null)
                ->where('usuario_id', $usuarioId)
                ->where('motivo_indisponibilidade', null)
                ->whereIn('status', ['ativo', 'pendente'])
                ->where('data_expiracao >', $agora)
                ->update(['deleted_at' => $agora, 'motivo_indisponibilidade' => 'exclusao_loja']);

            $db->table('lojas')->where('id', $id)
                ->where('usuario_id', $usuarioId)
                ->where('deleted_at', null)
                ->update(['deleted_at' => $agora]);

            if ($db->transStatus() === false || $db->transCommit() === false) {
                throw new \RuntimeException('Falha ao confirmar desativação.');
            }
        } catch (\Throwable $e) {
            $db->transRollback();
            log_message('error', 'Erro ao desativar loja: ' . $e->getMessage());
            return redirect()->to(site_url('perfil-loja'))
                ->with('erro', 'Não foi possível desativar a loja.');
        }

        session()->set('modo_perfil', 'pessoa');
        return redirect()->to(site_url('meu-perfil'))
            ->with('sucesso', 'Loja desativada. Os anúncios da loja foram excluídos logicamente; seus anúncios pessoais não foram alterados.');
    }

    // Reativa uma loja anteriormente desativada
    public function reativar(int $id): RedirectResponse
    {
        $usuarioId = session()->get('usuario_id');

        if (! $usuarioId) {
            return redirect()->to('/login');
        }

        $lojaModel = new LojaModel();

        // Verifica se já existe outra loja ativa
        $lojaAtiva = $lojaModel
            ->where('usuario_id', $usuarioId)
            ->first();

        if ($lojaAtiva) {
            return redirect()->to('/')
                ->with('erro', 'Desative sua loja atual antes de reativar outra.');
        }

        // Busca a loja desativada pertencente ao usuário
        $loja = $lojaModel
            ->onlyDeleted()
            ->where('id', $id)
            ->where('usuario_id', $usuarioId)
            ->first();

        if (! $loja) {
            return redirect()->to('/')
                ->with('erro', 'Loja desativada não encontrada ou você não tem permissão para reativá-la.');
        }

        // Atualiza deleted_at diretamente para NULL
        // O Model continua configurado para soft delete
        $db = db_connect();

        try {
            $db->table('lojas')
                ->where('id', $id)
                ->where('usuario_id', $usuarioId)
                ->where('deleted_at IS NOT NULL', null, false)
                ->update(['deleted_at' => null]);
        } catch (\Throwable $e) {
            log_message('error', 'Falha ao reativar loja: {erro}', [
                'erro' => $e->getMessage(),
            ]);

            return redirect()->to('/')
                ->with('erro', 'Não foi possível reativar a loja. Verifique se você já possui outra loja ativa.');
        }

        return redirect()->to('/')
            ->with('sucesso', 'Loja reativada com sucesso! Você já pode publicar novos anúncios.');
    }
}
