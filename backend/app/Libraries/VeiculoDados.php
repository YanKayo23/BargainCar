<?php

namespace App\Libraries;

class VeiculoDados
{
    public const COMBUSTIVEIS = [
        'flex' => 'Flex (gasolina / etanol)', 'gasolina' => 'Gasolina',
        'etanol' => 'Etanol', 'diesel' => 'Diesel', 'eletrico' => 'Elétrico',
        'hibrido' => 'Híbrido', 'gnv' => 'GNV', 'outro' => 'Outro',
    ];
    public const CAMBIOS = [
        'manual' => 'Manual', 'automatico' => 'Automático',
        'automatizado' => 'Automatizado', 'cvt' => 'CVT', 'outro' => 'Outro',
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

    public static function regras(): array
    {
        return [
            'ano_fabricacao' => 'required|integer|greater_than_equal_to[1900]|less_than_equal_to[' . date('Y') . ']',
            'ano_modelo' => 'required|integer|greater_than_equal_to[1900]|less_than_equal_to[' . (date('Y') + 1) . ']',
            'quilometragem' => 'required|integer|greater_than_equal_to[0]|less_than_equal_to[4294967295]',
            'combustivel' => 'required|in_list[' . implode(',', array_keys(self::COMBUSTIVEIS)) . ']',
            'cambio' => 'required|in_list[' . implode(',', array_keys(self::CAMBIOS)) . ']',
            'fabricante' => 'required|max_length[80]',
            'modelo' => 'required|max_length[100]',
            'versao' => 'permit_empty|max_length[120]',
        ];
    }

    public static function erroComplementar(array $dados): ?string
    {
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
        $campos['opcionais'] = json_encode(array_values(array_unique($opcionais)), JSON_UNESCAPED_UNICODE);
        return $campos;
    }

    public static function opcionaisSelecionados(?string $json): array
    {
        $valores = json_decode($json ?? '[]', true);
        return is_array($valores) ? array_values(array_filter($valores,
            static fn ($valor) => is_string($valor) && isset(self::OPCIONAIS[$valor]))) : [];
    }
}
