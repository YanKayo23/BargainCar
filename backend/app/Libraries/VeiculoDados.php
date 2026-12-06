<?php

namespace App\Libraries;

class VeiculoDados
{
    public const LIMITE_TITULO = 150;

    public const COMBUSTIVEIS = [
        'flex' => 'Flex', 'gasolina' => 'Gasolina',
        'diesel' => 'Diesel', 'eletrico' => 'Elétrico',
    ];
    public const CAMBIOS = [
        'manual' => 'Manual', 'automatico' => 'Automático',
    ];
    public const OPCIONAIS = [
        'ar_condicionado' => 'Ar-condicionado', 'direcao_hidraulica' => 'Direção hidráulica',
        'direcao_eletrica' => 'Direção elétrica', 'vidros_eletricos' => 'Vidros elétricos',
        'travas_eletricas' => 'Travas elétricas', 'airbags' => 'Airbags', 'freios_abs' => 'Freios ABS',
        'controle_estabilidade' => 'Controle de estabilidade', 'alarme' => 'Alarme',
        'rodas_liga_leve' => 'Rodas de liga leve', 'bancos_couro' => 'Bancos de couro',
        'central_multimidia' => 'Central multimídia', 'bluetooth' => 'Bluetooth',
        'camera_re' => 'Câmera de ré', 'sensor_estacionamento' => 'Sensor de estacionamento',
        'piloto_automatico' => 'Piloto automático', 'teto_solar' => 'Teto solar',
        'farol_neblina' => 'Faróis de neblina',
    ];
    public const FABRICANTES = [
        'Audi', 'BMW', 'BYD', 'Caoa Chery', 'Chevrolet', 'Citroën', 'Fiat', 'Ford',
        'GWM', 'Honda', 'Hyundai', 'JAC', 'Jaguar', 'Jeep', 'Kia', 'Land Rover',
        'Lexus', 'Mercedes-Benz', 'Mitsubishi', 'Nissan', 'Peugeot', 'Porsche',
        'RAM', 'Renault', 'Subaru', 'Suzuki', 'Toyota', 'Volkswagen', 'Volvo',
    ];

    public static function titulo(array $dados): string
    {
        $fabricante = self::normalizarTexto($dados['fabricante'] ?? '');
        foreach (self::FABRICANTES as $marca) {
            if (mb_strtolower($marca) === mb_strtolower($fabricante)) {
                $fabricante = $marca;
                break;
            }
        }

        $partes = array_filter([
            $fabricante,
            self::normalizarTexto($dados['modelo'] ?? ''),
            self::normalizarTexto($dados['versao'] ?? ''),
        ], static fn (string $parte): bool => $parte !== '');
        $ano = self::normalizarTexto($dados['ano_modelo'] ?? '');
        $ano = preg_match('/^[0-9]{4}$/D', $ano) ? $ano : '';
        $sufixo = $ano !== '' && $partes ? ' ' . $ano : $ano;
        $nome = mb_substr(implode(' ', $partes), 0, self::LIMITE_TITULO - strlen($sufixo));

        return rtrim($nome) . $sufixo;
    }

    private static function normalizarTexto(mixed $valor): string
    {
        if (!is_string($valor) && !is_int($valor)) {
            return '';
        }

        return trim(preg_replace('/[\s\p{Z}\x{0085}\x{FEFF}]+/u', ' ', (string) $valor) ?? '');
    }

    public static function regras(): array
    {
        return [
            'ano_fabricacao' => 'required|regex_match[/^[0-9]{4}$/]|integer|greater_than_equal_to[1900]|less_than_equal_to[' . date('Y') . ']',
            'ano_modelo' => 'required|regex_match[/^[0-9]{4}$/]|integer|greater_than_equal_to[1900]|less_than_equal_to[' . (date('Y') + 1) . ']',
            'quilometragem' => 'required|integer|greater_than_equal_to[0]|less_than_equal_to[4294967295]',
            'combustivel' => 'required|in_list[' . implode(',', array_keys(self::COMBUSTIVEIS)) . ']',
            'cambio' => 'required|in_list[' . implode(',', array_keys(self::CAMBIOS)) . ']',
            'fabricante' => 'required|max_length[80]',
            'modelo' => 'required|max_length[100]',
            'versao' => 'permit_empty|max_length[120]',
            'outros_opcionais' => 'permit_empty|max_length[500]',
        ];
    }

    public static function erroComplementar(array $dados): ?string
    {
        if (self::normalizarTexto($dados['fabricante'] ?? '') === ''
            || self::normalizarTexto($dados['modelo'] ?? '') === '') {
            return 'Informe o fabricante e o modelo do veículo.';
        }
        if ((int) $dados['ano_modelo'] < (int) $dados['ano_fabricacao']) {
            return 'O ano do modelo deve ser igual ou posterior ao ano de fabricação.';
        }
        $opcionais = $dados['opcionais'] ?? [];
        if (! is_array($opcionais) || count($opcionais) > count(self::OPCIONAIS)) {
            return 'Selecione os opcionais da lista.';
        }
        foreach ($opcionais as $opcional) {
            if (! is_string($opcional) || ! array_key_exists($opcional, self::OPCIONAIS)) {
                return 'Selecione os opcionais da lista.';
            }
        }
        return null;
    }

    public static function campos(array $validados, array $opcionais): array
    {
        $campos = array_intersect_key($validados, self::regras());
        $campos['versao'] = $campos['versao'] ?? '';
        $outros = trim((string) ($campos['outros_opcionais'] ?? ''));
        unset($campos['outros_opcionais']);
        $lista = array_values(array_unique($opcionais));
        if ($outros !== '') $lista[] = ['outros' => $outros];
        $campos['opcionais'] = json_encode($lista, JSON_UNESCAPED_UNICODE);
        return $campos;
    }

    public static function outrosOpcionais(?string $json): string
    {
        $lista = json_decode($json ?? '[]', true);
        if (!is_array($lista)) return '';
        foreach ($lista as $item) {
            if (is_array($item) && is_string($item['outros'] ?? null)) return $item['outros'];
        }
        return '';
    }

    public static function opcionaisSelecionados(?string $json): array
    {
        $valores = json_decode($json ?? '[]', true);
        return is_array($valores) ? array_values(array_filter($valores,
            static fn ($valor) => is_string($valor) && isset(self::OPCIONAIS[$valor]))) : [];
    }
}
