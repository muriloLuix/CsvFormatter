<!DOCTYPE html>
<html lang="pt-br">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="ie=edge">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <link rel="icon" href="{{ asset('images/excel.png') }}">
    <title> | CSV FORMATTER</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>

<body>
    <div class="container">
        <div class="card">
            <h1>Importar Arquivo Excel</h1>
            <form id="uploadForm">
                <label for="fileInput" class="custom-file-label">Selecione um arquivo .xlsx</label>
                <div class="input-file-wrapper">
                    <button type="button" class="button-file"
                        onclick="document.getElementById('fileInput').click()">Escolher arquivo</button>
                    <input type="file" id="fileInput" accept=".xlsx" required />
                </div>
                <button type="submit">Importar</button>
            </form>
            <p id="fileName"></p>
        </div>
    </div>
    <!-- Modal de Prévia -->
    <div id="preview-modal" class="modal-overlay" style="display:none;">
        <div class="modal-content">
            <button id="closePreviewModal" class="close-modal" type="button">&times;</button>
            <h2>Prévia do arquivo</h2>
            <div id="preview-table-wrapper"></div>
            <button id="downloadBtn" type="button" style="margin-top:1.5rem; display:none;">Baixar CSV</button>
        </div>
    </div>
</body>

</html>
