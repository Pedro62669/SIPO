<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // Renomear unidades
        DB::table('unidades')->where('id', 1)->update(['descricao' => 'SECRETARIA MUNICIPAL DE GOVERNO']);
        DB::table('unidades')->where('id', 2)->update(['descricao' => 'PROCURADORIA JURIDICA DO MUNICIPIO']);

        // Atualizar subunidade 1 da unidade 1 (GABINETE DO PRESIDENTE → COORDENADORIA MUN DE PROTEÇÃO E DEFESA C)
        DB::table('subunidades')->where('id', 1)->update(['descricao' => 'COORDENADORIA MUN DE PROTEÇÃO E DEFESA C']);

        // Excluir subunidades que não constam na lista correta
        $idsParaExcluir = [
            61,       // unidade 1, codigo 0 (duplicata)
            47, 2, 3, 4, 5, 6, 7, 8, 9, 10, // unidade 2: todos os subs (unidade vira sem sub)
            48,       // unidade 3, codigo 3
            49,       // unidade 4, codigo 4
            50,       // unidade 5, codigo 5
            51,       // unidade 11, codigo 11
            52,       // unidade 12, codigo 12
            53,       // unidade 13, codigo 13
            54,       // unidade 14, codigo 14
            46,       // unidade 15, codigo 2 (DEPARTAMENTO DE AGUA E ESGOTO-DAE)
            55,       // unidade 19 (código 20)
            56,       // unidade 20 (código 22)
            57,       // unidade 21 (código 23)
            58,       // unidade 22 (código 24)
            59,       // unidade 23 (código 25)
            60,       // unidade 24 (código 26)
        ];

        DB::table('subunidades')->whereIn('id', $idsParaExcluir)->delete();
    }

    public function down(): void
    {
        // Reverter nomes das unidades
        DB::table('unidades')->where('id', 1)->update(['descricao' => 'GABINETE']);
        DB::table('unidades')->where('id', 2)->update(['descricao' => 'SECRETARIA']);

        // Reverter nome da subunidade 1
        DB::table('subunidades')->where('id', 1)->update(['descricao' => 'GABINETE DO PRESIDENTE']);

        // Recriar subunidades excluídas
        DB::table('subunidades')->insert([
            // unidade 1, codigo 0
            ['id' => 61, 'unidade_id' => 1,  'codigo' => 0,  'descricao' => 'SECRETARIA MUNICIPAL DE GOVERNO'],
            // unidade 2
            ['id' => 47, 'unidade_id' => 2,  'codigo' => 0,  'descricao' => 'PROCURADORIA JURÍDICA DO MUNICÍPIO'],
            ['id' => 2,  'unidade_id' => 2,  'codigo' => 1,  'descricao' => 'DEPTO DE PESSOAL'],
            ['id' => 3,  'unidade_id' => 2,  'codigo' => 2,  'descricao' => 'DEPTO ADMINISTRATIVO/CONTABIL'],
            ['id' => 4,  'unidade_id' => 2,  'codigo' => 3,  'descricao' => 'CAC - CENTRO DE ATENÇÃO AO CIDADÃO'],
            ['id' => 5,  'unidade_id' => 2,  'codigo' => 4,  'descricao' => 'PROCON'],
            ['id' => 6,  'unidade_id' => 2,  'codigo' => 5,  'descricao' => 'ESCOLA DO LEGISLATIVO'],
            ['id' => 7,  'unidade_id' => 2,  'codigo' => 6,  'descricao' => 'PROCURADORIA'],
            ['id' => 8,  'unidade_id' => 2,  'codigo' => 7,  'descricao' => 'CPD - CENTRO DE PROCESSAMENTO DE DADOS'],
            ['id' => 9,  'unidade_id' => 2,  'codigo' => 8,  'descricao' => 'DEPTO DE ZELADORIA'],
            ['id' => 10, 'unidade_id' => 2,  'codigo' => 9,  'descricao' => 'DEPTO DE COMUNICAÇÃO'],
            // unidades sem sub
            ['id' => 48, 'unidade_id' => 3,  'codigo' => 3,  'descricao' => 'SECRETARIA MUNICIPAL DE ADMINISTRAÇÃO'],
            ['id' => 49, 'unidade_id' => 4,  'codigo' => 4,  'descricao' => 'SECRETARIA MUNICIPAL DE FAZENDA'],
            ['id' => 50, 'unidade_id' => 5,  'codigo' => 5,  'descricao' => 'SECRETARIA MUNICIPAL DE OBRAS'],
            ['id' => 51, 'unidade_id' => 11, 'codigo' => 11, 'descricao' => 'SECRETARIA MUNICIPAL DE AGRICULTURA'],
            ['id' => 52, 'unidade_id' => 12, 'codigo' => 12, 'descricao' => 'FUNDO MUNICIPAL DE ASSISTÊNCIA SOCIAL'],
            ['id' => 53, 'unidade_id' => 13, 'codigo' => 13, 'descricao' => 'FUNDO MUNICIPAL DA CRIANÇA E DO ADOLESCENTE'],
            ['id' => 54, 'unidade_id' => 14, 'codigo' => 14, 'descricao' => 'SECRETARIA MUNICIPAL DE PLANEJAMENTO'],
            // unidade 15, sub 2
            ['id' => 46, 'unidade_id' => 15, 'codigo' => 2,  'descricao' => 'DEPARTAMENTO DE AGUA E ESGOTO-DAE'],
            // unidades 19-24
            ['id' => 55, 'unidade_id' => 19, 'codigo' => 20, 'descricao' => 'SECRETARIA MUNICIPAL DE CIÊNCIA E TEC.'],
            ['id' => 56, 'unidade_id' => 20, 'codigo' => 22, 'descricao' => 'FUNDO MUNICIPAL DO IDOSO'],
            ['id' => 57, 'unidade_id' => 21, 'codigo' => 23, 'descricao' => 'GABINETE DO PREFEITO'],
            ['id' => 58, 'unidade_id' => 22, 'codigo' => 0,  'descricao' => 'SECRETARIA MUNICIPAL DE GESTÃO DE PESSOAS'],
            ['id' => 59, 'unidade_id' => 23, 'codigo' => 0,  'descricao' => 'Subunidade 0'],
            ['id' => 60, 'unidade_id' => 24, 'codigo' => 0,  'descricao' => 'Subunidade 0'],
        ]);
    }
};
