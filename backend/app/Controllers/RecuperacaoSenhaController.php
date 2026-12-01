<?php

namespace App\Controllers;

use App\Services\RecuperacaoSenhaService;
use CodeIgniter\HTTP\RedirectResponse;
use Throwable;

class RecuperacaoSenhaController extends BaseController
{
    private const AVISO = 'Se esse e-mail estiver cadastrado, você vai receber um link em instantes. Confira também a caixa de spam e verifique se digitou o e-mail corretamente.';

    public function formulario(): string
    {
        return view('auth/recuperar_senha');
    }

    public function solicitar(): RedirectResponse
    {
        $entrada = $this->request->getPost('email');
        $email = is_string($entrada) ? strtolower(trim($entrada)) : '';
        if (strlen($email) > 150 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return redirect()->to(site_url('esqueci-senha'))->with('erro', 'Informe um e-mail válido.');
        }

        $limite = service('throttler');
        if ($limite->check('recuperar-ip-' . hash('sha256', $this->request->getIPAddress()), 5, 3600)
            && $limite->check('recuperar-email-' . hash('sha256', $email), 1, 120)) {
            try {
                (new RecuperacaoSenhaService(db_connect()))->solicitar($email);
            } catch (Throwable) {
                log_message('error', 'Falha ao processar uma solicitação de redefinição de senha.');
            }
        }

        return redirect()->to(site_url('esqueci-senha'))->with('aviso', self::AVISO);
    }

    public function abrirLink(string $token): RedirectResponse
    {
        if (!preg_match('/^[a-f0-9]{64}$/D', $token)) {
            return $this->linkInvalido();
        }

        $hash = hash('sha256', $token);
        if (!(new RecuperacaoSenhaService(db_connect()))->validar($hash)) {
            return $this->linkInvalido();
        }

        session()->set('recuperacao_senha', ['hash' => $hash, 'contexto' => bin2hex(random_bytes(16))]);
        return redirect()->to(site_url('redefinir-senha'))
            ->setHeader('Referrer-Policy', 'no-referrer')->setHeader('Cache-Control', 'no-store');
    }

    public function formularioRedefinir(): string|RedirectResponse
    {
        $pedido = session()->get('recuperacao_senha');
        if (!$pedido || !(new RecuperacaoSenhaService(db_connect()))->validar($pedido['hash'])) {
            return $this->linkInvalido();
        }

        $this->response->setHeader('Referrer-Policy', 'no-referrer');
        $this->response->setHeader('Cache-Control', 'no-store');
        return view('auth/recuperar_senha', ['contexto' => $pedido['contexto']]);
    }

    public function redefinir(): RedirectResponse
    {
        $pedido = session()->get('recuperacao_senha');
        $contexto = $this->request->getPost('contexto');
        if (!$pedido || !is_string($contexto) || !hash_equals($pedido['contexto'], $contexto)) {
            return $this->linkInvalido();
        }

        $senha = $this->request->getPost('senha');
        $confirmacao = $this->request->getPost('confirmar_senha');
        if (!is_string($senha) || mb_strlen($senha) < 8 || strlen($senha) > 72
            || !preg_match('/[A-Z]/', $senha) || str_contains($senha, "\0")) {
            return redirect()->to(site_url('redefinir-senha'))
                ->with('erro', 'Use pelo menos 8 caracteres, uma letra maiúscula (A–Z) e no máximo 72 bytes.');
        }
        if ($senha !== $confirmacao) {
            return redirect()->to(site_url('redefinir-senha'))->with('erro', 'As senhas precisam ser iguais.');
        }

        try {
            $alterada = (new RecuperacaoSenhaService(db_connect()))->redefinir($pedido['hash'], $senha);
        } catch (Throwable) {
            log_message('error', 'Falha ao gravar uma redefinição de senha.');
            return redirect()->to(site_url('redefinir-senha'))
                ->with('erro', 'Não foi possível salvar a senha. Tente novamente.');
        }

        session()->remove('recuperacao_senha');
        if (!$alterada) {
            return $this->linkInvalido();
        }

        session()->remove(['logado', 'usuario_id', 'usuario_nome', 'modo_perfil', 'retorno_renovacao']);
        session()->regenerate(true);
        return redirect()->to(site_url('login'))->with('senha_redefinida', 'Senha redefinida. Entre com a nova senha.');
    }

    private function linkInvalido(): RedirectResponse
    {
        return redirect()->to(site_url('esqueci-senha'))
            ->setHeader('Referrer-Policy', 'no-referrer')->setHeader('Cache-Control', 'no-store')
            ->with('erro', 'Este link é inválido ou expirou. Solicite outro para redefinir a senha.');
    }
}
