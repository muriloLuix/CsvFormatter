import "./bootstrap";

// JS para o formulário de upload de arquivo .xlsx
window.addEventListener("DOMContentLoaded", () => {
    // Variáveis do DOM
    const inputArquivo = document.getElementById("fileInput");
    const nomeArquivo = document.getElementById("fileName");
    const formularioUpload = document.getElementById("uploadForm");
    const modalPrevia = document.getElementById("preview-modal");
    const fecharModalPrevia = document.getElementById("closePreviewModal");
    const tabelaPreviaWrapper = document.getElementById(
        "preview-table-wrapper"
    );
    const botaoBaixar = document.getElementById("downloadBtn");
    let ultimoArquivo = null;

    /*
    * Função para renderizar a tabela de prévia
    * @param {Array} previa - Array de arrays com os dados da prévia
    */
    function renderizarTabelaPrevia(previa) {
        // Verifica se o elemento tabelaPreviaWrapper existe
        if (!tabelaPreviaWrapper) return;

        // Verifica se o array previa é vazio
        if (!previa || previa.length === 0) {
            tabelaPreviaWrapper.innerHTML = "<p>Nenhum dado para exibir.</p>";
            return;
        }

        // Variável para armazenar o HTML da tabela
        let html =
            '<table style="width:100%;border-collapse:collapse;text-align:center;">';
        html +=
            '<thead><tr><th style="border-bottom:2px solid #4f8cff;padding:8px;">Data</th><th style="border-bottom:2px solid #4f8cff;padding:8px;">Índice</th></tr></thead>';
        html += "<tbody>";

        // Loop para percorrer as linhas da prévia
        previa.forEach((linha) => {
            html += `<tr><td style="padding:6px 8px;border-bottom:1px solid #e0e7ef;">${
                linha[0] ?? ""
            }</td><td style="padding:6px 8px;border-bottom:1px solid #e0e7ef;">${
                linha[1] ?? ""
            }</td></tr>`;
        });

        // Fecha a tabela
        html += "</tbody></table>";
        tabelaPreviaWrapper.innerHTML = html;
    }

    /*
    * Função para abrir o modal de prévia
    */
    function abrirModalPrevia() {
        if (modalPrevia) {
            modalPrevia.style.display = "flex";
            document.body.style.overflow = "hidden";
        }
    }

    /*
    * Função para fechar o modal de prévia
    */
    function fecharPrevia() {
        if (modalPrevia) {
            modalPrevia.style.display = "none";
            document.body.style.overflow = "";
        }
    }

    // Evento para fechar o modal de prévia
    if (fecharModalPrevia) {
        fecharModalPrevia.addEventListener("click", fecharPrevia);
    }

    // Evento para fechar o modal de prévia
    if (modalPrevia) {
        modalPrevia.addEventListener("click", function (e) {
            if (e.target === modalPrevia) fecharPrevia();
        });
    }

    // Evento para selecionar o arquivo
    if (inputArquivo && nomeArquivo && formularioUpload) {
        inputArquivo.addEventListener("change", function (e) {
            const arquivo = e.target.files[0];
            ultimoArquivo = arquivo;
            if (modalPrevia) modalPrevia.style.display = "none";
            if (botaoBaixar) botaoBaixar.style.display = "none";
            if (arquivo) {
                if (!arquivo.name.endsWith(".xlsx")) {
                    nomeArquivo.textContent =
                        "Por favor, selecione um arquivo .xlsx válido.";
                    nomeArquivo.classList.add("error");
                    e.target.value = "";
                } else {
                    nomeArquivo.textContent = `Arquivo selecionado: ${arquivo.name}`;
                    nomeArquivo.classList.remove("error");
                }
            } else {
                nomeArquivo.textContent = "";
                nomeArquivo.classList.remove("error");
            }
        });

        // Evento para enviar o arquivo
        formularioUpload.addEventListener("submit", async function (e) {
            e.preventDefault();
            if (!inputArquivo.files[0]) return;
            nomeArquivo.textContent = "Processando prévia...";
            nomeArquivo.classList.remove("error");
            if (modalPrevia) modalPrevia.style.display = "none";
            if (botaoBaixar) botaoBaixar.style.display = "none";
            const formData = new FormData();
            formData.append("file", inputArquivo.files[0]);
            try {
                const resposta = await fetch("/preview-xlsx", {
                    method: "POST",
                    headers: {
                        "X-Requested-With": "XMLHttpRequest",
                        "X-CSRF-TOKEN": document
                            .querySelector('meta[name="csrf-token"]')
                            .getAttribute("content"),
                    },
                    body: formData,
                });
                if (!resposta.ok) {
                    let msg = "Erro ao processar o arquivo.";
                    try {
                        const data = await resposta.json();
                        if (data && data.error) msg = data.error;
                    } catch {}
                    throw new Error(msg);
                }
                const data = await resposta.json();
                if (data.preview) {
                    renderizarTabelaPrevia(data.preview);
                    abrirModalPrevia();
                    if (botaoBaixar) botaoBaixar.style.display = "inline-block";
                    nomeArquivo.textContent =
                        'Prévia gerada. Confira abaixo e clique em "Baixar CSV" se estiver tudo certo!';
                } else {
                    fecharPrevia();
                    nomeArquivo.textContent = "Não foi possível gerar a prévia.";
                }
            } catch (err) {
                fecharPrevia();
                nomeArquivo.textContent = "Erro ao importar: " + err.message;
                nomeArquivo.classList.add("error");
            }
        });

        // Evento para baixar o arquivo
        if (botaoBaixar) {
            botaoBaixar.addEventListener("click", async function () {
                if (!ultimoArquivo) return;
                nomeArquivo.textContent = "Processando download...";
                nomeArquivo.classList.remove("error");
                const formData = new FormData();
                formData.append("file", ultimoArquivo);
                try {
                    const resposta = await fetch("/importar-xlsx", {
                        method: "POST",
                        headers: {
                            "X-Requested-With": "XMLHttpRequest",
                            "X-CSRF-TOKEN": document
                                .querySelector('meta[name="csrf-token"]')
                                .getAttribute("content"),
                        },
                        body: formData,
                    });
                    if (!resposta.ok) {
                        let msg = "Erro ao processar o arquivo.";
                        try {
                            const data = await resposta.json();
                            if (data && data.error) msg = data.error;
                        } catch {}
                        throw new Error(msg);
                    }
                    const blob = await resposta.blob();
                    const url = window.URL.createObjectURL(blob);
                    const a = document.createElement("a");
                    a.href = url;
                    a.download = obterNomeMesAtual();
                    document.body.appendChild(a);
                    a.click();
                    a.remove();
                    window.URL.revokeObjectURL(url);
                    nomeArquivo.textContent =
                        "Arquivo processado e baixado com sucesso!";
                    inputArquivo.value = "";
                    fecharPrevia();
                } catch (err) {
                    fecharPrevia();
                    nomeArquivo.textContent = "Erro ao importar: " + err.message;
                    nomeArquivo.classList.add("error");
                }
            });
        }
    }

    /*
    * Função para gerar o nome do mês atual
    */
    function obterNomeMesAtual() {
        const meses = [
            "janeiro",
            "fevereiro",
            "março",
            "abril",
            "maio",
            "junho",
            "julho",
            "agosto",
            "setembro",
            "outubro",
            "novembro",
            "dezembro",
        ];
        const data = new Date();
        return meses[data.getMonth()] + ".csv";
    }
});
