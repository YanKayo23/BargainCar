<?php

namespace App\Controllers;

use App\Services\RenovacaoService;
use CodeIgniter\HTTP\RedirectResponse;

class RenovacoesController extends BaseController
{
    public function confirmar(int $id, int $prazo, string $resposta): string|RedirectResponse
    {
        if (!in_array($resposta, ['sim', 'nao'], true)) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }
        if (session()->get('logado') !== true) {
            session()->set('retorno_renovacao', [$id, $prazo, $resposta]);
            return redirect()->to(site_url('login'));
        }

        $anuncio = (new RenovacaoService(db_connect()))->encontrar($id, (int) session()->get('usuario_id'), $prazo);
        if (!$anuncio) {
            return redirect()->to(site_url('/'))->with('erro', 'Este aviso de renovação já foi respondido ou perdeu a validade.');
        }

        $this->response->setHeader('Cache-Control', 'private, no-store');
        return view('anuncios/ConfirmarRenovacao', compact('anuncio', 'id', 'prazo', 'resposta'));
    }

    public function responder(int $id): RedirectResponse
    {
        $prazo = filter_var($this->request->getPost('prazo'), FILTER_VALIDATE_INT);
        $resposta = $this->request->getPost('resposta');
        if (!$prazo || !in_array($resposta, ['sim', 'nao'], true)) {
            return redirect()->to(site_url('/'))->with('erro', 'Resposta de renovação inválida.');
        }

        $renovado = (new RenovacaoService(db_connect()))->responder(
            $id, (int) session()->get('usuario_id'), $prazo, $resposta === 'sim'
        );
        if (!$renovado) {
            return redirect()->to(site_url('/'))->with('erro', 'Este aviso de renovação já foi respondido ou perdeu a validade.');
        }

        return redirect()->to(site_url('/'))->with('sucesso', $resposta === 'sim'
            ? 'O anúncio foi renovado por mais 30 dias.'
            : 'A resposta foi salva. O anúncio sairá do ar no vencimento original.');
    }
}
