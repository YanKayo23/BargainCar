<?php

namespace App\Libraries;

use App\Models\CidadeModel;
use Throwable;

class LocalizacaoPorIp
{
    public function encontrarCidade(string $ip): ?array
    {
        if (!env('geoip.enabled', true)
            || !filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_GLOBAL_RANGE)) {
            return null;
        }

        $cache = cache();
        $chave = 'geoip_' . hash('sha256', inet_pton($ip));
        $guardado = $cache->get($chave);
        if (is_array($guardado)) {
            return $guardado['cidade'];
        }

        $localizacao = $this->consultar($ip);
        $nome = $localizacao['city'] ?? null;
        $uf = $localizacao['region_code'] ?? null;
        $cidade = null;
        if (($localizacao['country_code'] ?? null) === 'BR' && is_string($nome) && is_string($uf)) {
            $uf = strtoupper(trim($uf));
            if (str_starts_with($uf, 'BR-')) {
                $uf = substr($uf, 3);
            }
            $cidade = (new CidadeModel())->where('nome', trim($nome))->where('uf', $uf)->first();
        }

        // Respostas sem cidade também ficam em cache para evitar consultar a cada visita.
        $cache->save($chave, ['cidade' => $cidade], $cidade ? 21600 : 300);

        return $cidade;
    }

    private function consultar(string $ip): array
    {
        $token = trim((string) env('geoip.ipapiKey', ''));
        $opcoes = [
            'connect_timeout' => 0.8,
            'timeout' => 1.5,
            'http_errors' => false,
            'allow_redirects' => false,
            'headers' => ['Accept' => 'application/json'],
        ];
        if ($token !== '') {
            $opcoes['query'] = ['key' => $token];
        }

        try {
            $resposta = service('curlrequest')->get("https://ipapi.co/$ip/json/", $opcoes);
            if ($resposta->getStatusCode() === 200) {
                $dados = json_decode($resposta->getBody(), true);
                if (is_array($dados) && empty($dados['error'])) {
                    return $dados;
                }
            }
        } catch (Throwable) {
            // A seleção manual continua disponível se o provedor estiver inacessível.
        }

        return [];
    }
}
