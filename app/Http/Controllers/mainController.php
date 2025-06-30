<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use Illuminate\Support\Facades\Storage;

class MainController extends Controller
{
    public function index()
    {
        return view('main');
    }

    public function importarXlsx(Request $requisicao)
    {
        try {
            $requisicao->validate([
                'file' => 'required|file|mimes:xlsx',
            ]);

            $arquivo = $requisicao->file('file');
            $planilha = IOFactory::load($arquivo->getPathname());
            $aba = $planilha->getActiveSheet();

            // Excluir a coluna A (índice 1)
            $aba->removeColumn('A', 1);

            // Remover colunas C em diante (ficar só com A e B)
            $ultimaColuna = $aba->getHighestColumn();
            if ($ultimaColuna > 'B') {
                // Remove da C até o final
                $indiceColunaC = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::columnIndexFromString('C');
                $indiceUltimaColuna = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::columnIndexFromString($ultimaColuna);
                $aba->removeColumn('C', $indiceUltimaColuna - $indiceColunaC + 1);
            }

            // Excluir as linhas 1 até 9 (índice 1-9)
            $aba->removeRow(1, 9);

            // Formatar datas da coluna A para dd/mm/yyyy e valores da B para vírgula e 6 casas decimais
            $ultimaLinha = $aba->getHighestRow();
            for ($linha = 1; $linha <= $ultimaLinha; $linha++) {
                $celulaA = $aba->getCell('A' . $linha);
                $celulaB = $aba->getCell('B' . $linha);
                $valorA = $celulaA->getValue();
                $valorB = $celulaB->getValue();
                // Data
                if ($valorA) {
                    if (is_numeric($valorA)) {
                        $data = \PhpOffice\PhpSpreadsheet\Shared\Date::excelToDateTimeObject($valorA);
                        $celulaA->setValue($data->format('d/m/Y'));
                    } else {
                        $data = date_create($valorA);
                        if ($data) {
                            $celulaA->setValue($data->format('d/m/Y'));
                        }
                    }
                }
                // Valor numérico com vírgula e 6 casas decimais
                if ($valorB !== null && $valorB !== '') {
                    if (is_numeric(str_replace(',', '.', $valorB))) {
                        $valorFloat = floatval(str_replace(',', '.', $valorB));
                        $celulaB->setValue(number_format($valorFloat, 6, ',', ''));
                    }
                }
            }

            // Remover linhas em branco (onde A e B estão vazios)
            for ($linha = $ultimaLinha; $linha >= 1; $linha--) {
                $valorA = $aba->getCell('A' . $linha)->getValue();
                $valorB = $aba->getCell('B' . $linha)->getValue();
                if ((empty($valorA) || trim($valorA) === '') && (empty($valorB) || trim($valorB) === '')) {
                    $aba->removeRow($linha, 1);
                }
            }

            // Salvar como CSV separado por ponto e vírgula, sem aspas
            $escritor = IOFactory::createWriter($planilha, 'Csv');
            $escritor->setDelimiter(';');
            $escritor->setEnclosure(''); // Sem aspas
            $escritor->setLineEnding("\n");
            $escritor->setSheetIndex(0);

            $caminhoTemporario = storage_path('app/temp_import.csv');
            $escritor->save($caminhoTemporario);

            // Remover linhas em branco no final do arquivo CSV
            $linhas = file($caminhoTemporario, FILE_IGNORE_NEW_LINES);
            while (count($linhas) > 0 && trim(end($linhas)) === '') {
                array_pop($linhas);
            }
            file_put_contents($caminhoTemporario, implode("\n", $linhas));

            // Gerar nome do mês atual
            $meses = [
                1 => 'janeiro',
                2 => 'fevereiro',
                3 => 'março',
                4 => 'abril',
                5 => 'maio',
                6 => 'junho',
                7 => 'julho',
                8 => 'agosto',
                9 => 'setembro',
                10 => 'outubro',
                11 => 'novembro',
                12 => 'dezembro'
            ];
            $mesAtual = $meses[(int) date('n')];
            $nomeArquivo = $mesAtual . '.csv';

            return response()->download($caminhoTemporario, $nomeArquivo)->deleteFileAfterSend(true);
        } catch (\Throwable $e) {
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }

    public function previaXlsx(Request $requisicao)
    {
        try {
            $requisicao->validate([
                'file' => 'required|file|mimes:xlsx',
            ]);

            $arquivo = $requisicao->file('file');
            $planilha = IOFactory::load($arquivo->getPathname());
            $aba = $planilha->getActiveSheet();

            // Excluir a coluna A (índice 1)
            $aba->removeColumn('A', 1);

            // Remover colunas C em diante (ficar só com A e B)
            $ultimaColuna = $aba->getHighestColumn();
            if ($ultimaColuna > 'B') {
                $indiceColunaC = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::columnIndexFromString('C');
                $indiceUltimaColuna = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::columnIndexFromString($ultimaColuna);
                $aba->removeColumn('C', $indiceUltimaColuna - $indiceColunaC + 1);
            }

            // Excluir as linhas 1 até 9 (índice 1-9)
            $aba->removeRow(1, 9);

            // Formatar datas da coluna A para dd/mm/yyyy e valores da B para vírgula e 6 casas decimais
            $ultimaLinha = $aba->getHighestRow();
            for ($linha = 1; $linha <= $ultimaLinha; $linha++) {
                $celulaA = $aba->getCell('A' . $linha);
                $celulaB = $aba->getCell('B' . $linha);
                $valorA = $celulaA->getValue();
                $valorB = $celulaB->getValue();
                // Data
                if ($valorA) {
                    if (is_numeric($valorA)) {
                        $data = \PhpOffice\PhpSpreadsheet\Shared\Date::excelToDateTimeObject($valorA);
                        $celulaA->setValue($data->format('d/m/Y'));
                    } else {
                        $data = date_create($valorA);
                        if ($data) {
                            $celulaA->setValue($data->format('d/m/Y'));
                        }
                    }
                }
                // Valor numérico com vírgula e 6 casas decimais
                if ($valorB !== null && $valorB !== '') {
                    if (is_numeric(str_replace(',', '.', $valorB))) {
                        $valorFloat = floatval(str_replace(',', '.', $valorB));
                        $celulaB->setValue(number_format($valorFloat, 6, ',', ''));
                    }
                }
            }

            // Remover linhas em branco (onde A e B estão vazios)
            for ($linha = $ultimaLinha; $linha >= 1; $linha--) {
                $valorA = $aba->getCell('A' . $linha)->getValue();
                $valorB = $aba->getCell('B' . $linha)->getValue();
                if ((empty($valorA) || trim($valorA) === '') && (empty($valorB) || trim($valorB) === '')) {
                    $aba->removeRow($linha, 1);
                }
            }

            // Gerar prévia das primeiras 10 linhas
            $previa = [];
            $ultimaLinha = $aba->getHighestRow();
            for ($linha = 1; $linha <= min(10, $ultimaLinha); $linha++) {
                $celulaA = $aba->getCell('A' . $linha)->getValue();
                $celulaB = $aba->getCell('B' . $linha)->getValue();
                $previa[] = [$celulaA, $celulaB];
            }

            return response()->json(['preview' => $previa]);
        } catch (\Throwable $e) {
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }
}
