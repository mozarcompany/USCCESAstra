<!-- Include PDF.js library -->
<script src="https://cdnjs.cloudflare.com/ajax/libs/pdf.js/2.10.377/pdf.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/pdf.js/2.10.377/pdf.worker.min.js"></script>

<div id="viewPDFModal" class="modal" style="display: none; justify-content: center; align-items: center; width: 100%; height: 100%; position: fixed; z-index: 1000">
    <div class="modal-content" style="max-width: 85%; height: 85%; width: 100%; padding: 10px; border-radius: 10px; padding: 10px; overflow: hidden; display: flex; flex-direction: column;">
        <div class="pdf-header">
            <div class="pdf-controls">
                <button onclick="changeZoom(-0.25)" class="control-btn">
                    <i class="fa fa-search-minus"></i>
                </button>
                <span id="zoomLevel">100%</span>
                <button onclick="changeZoom(0.25)" class="control-btn">
                    <i class="fa fa-search-plus"></i>
                </button>
                <span class="separator">|</span>
                <span>Page: <span id="currentPage">0</span> / <span id="totalPages">0</span></span>
                <button onclick="changePage(-1)" class="control-btn">
                    <i class="fa fa-chevron-left"></i>
                </button>
                <button onclick="changePage(1)" class="control-btn">
                    <i class="fa fa-chevron-right"></i>
                </button>
                <span class="separator">|</span>
                <button onclick="downloadPDF()" class="control-btn">
                    <i class="fa fa-download"></i> Download
                </button>
            </div>
        </div>
        <div id="pdfContainer">
            <canvas id="pdfCanvas"></canvas>
        </div>
        <br>
        <button class="cancel-button" style="margin-left: auto; margin-bottom: 10px;" onclick="closeModal('viewPDF')">Close</button>
    </div>
</div>

<style>
.pdf-header {
    padding: 15px;
    border-bottom: 1px solid #ddd;
    display: flex;
    justify-content: space-between;
    align-items: center;
    background: #f8f9fa;
}

.pdf-controls {
    display: flex;
    align-items: center;
    gap: 10px;
}

.control-btn {
    padding: 5px 10px;
    border: 1px solid #ddd;
    background: white;
    border-radius: 4px;
    cursor: pointer;
}

.control-btn:hover {
    background: #f0f0f0;
}

.separator {
    color: #ddd;
    margin: 0 10px;
}

#pdfContainer {
    flex: 1;
    overflow: auto;
    padding: 20px;
    display: flex;
    justify-content: flex-start; /* Change from center to flex-start */
    align-items: flex-start;
    background: #f0f0f0;
    min-width: 0;
    min-height: 0;
}

#pdfCanvas {
    background: white;
    box-shadow: 0 2px 5px rgba(0,0,0,0.1);
    max-width: none !important;
    height: auto !important;
    margin: 0 auto;
}

@media only screen and (max-width: 1000px) {
    .pdf-controls {
        flex-wrap: wrap; /* Allow controls to wrap to the next line */
        gap: 5px; /* Reduce gap for smaller screens */
        font-size: 10px;
    }

    .control-btn {
        padding: 5px 8px; /* Adjust padding for smaller buttons */
        font-size: 12px; /* Reduce font size */
    }

    #pdfContainer {
        padding: 10px; /* Reduce padding for smaller screens */
    }
}
</style>

<script>
let currentPDF = null;
let currentPage = 1;
let zoom = 1.0;
let pdfPath = '';

function viewPDF(path) {
    pdfPath = path;
    const modal = document.getElementById('viewPDFModal');
    const canvas = document.getElementById('pdfCanvas');
    
    // Show modal
    modal.style.display = 'flex';
    
    // Load the PDF
    pdfjsLib.getDocument(path).promise.then(pdf => {
        currentPDF = pdf;
        document.getElementById('totalPages').textContent = pdf.numPages;
        renderPage(currentPage);
    });
}

function renderPage(pageNumber) {
    currentPDF.getPage(pageNumber).then(page => {
        const canvas = document.getElementById('pdfCanvas');
        const context = canvas.getContext('2d');
        
        const viewport = page.getViewport({ scale: zoom });
        canvas.height = viewport.height;
        canvas.width = viewport.width;

        // Clear the canvas before rendering
        context.clearRect(0, 0, canvas.width, canvas.height);

        const renderContext = {
            canvasContext: context,
            viewport: viewport
        };

        page.render(renderContext);
        document.getElementById('currentPage').textContent = pageNumber;
    });
}

function changePage(offset) {
    const newPage = currentPage + offset;
    if (newPage >= 1 && newPage <= currentPDF.numPages) {
        currentPage = newPage;
        renderPage(currentPage);
    }
}

function changeZoom(delta) {
    zoom = Math.max(0.25, Math.min(3, zoom + delta));
    document.getElementById('zoomLevel').textContent = `${Math.round(zoom * 100)}%`;
    renderPage(currentPage);
}

function downloadPDF() {
    // Create a temporary link element
    const link = document.createElement('a');
    link.href = pdfPath;
    link.download = 'document.pdf';
    document.body.appendChild(link);
    link.click();
    document.body.removeChild(link);
}

function closeModal(modalType) {
    document.getElementById(modalType + 'Modal').style.display = 'none';
    currentPDF = null;
    currentPage = 1;
    zoom = 1.0;
    document.getElementById('zoomLevel').textContent = '100%';
    const canvas = document.getElementById('pdfCanvas');
    const context = canvas.getContext('2d');
    context.clearRect(0, 0, canvas.width, canvas.height);
}

// Handle keyboard navigation
document.addEventListener('keydown', (e) => {
    if (!currentPDF) return;
    
    switch(e.key) {
        case 'ArrowLeft':
            changePage(-1);
            break;
        case 'ArrowRight':
            changePage(1);
            break;
        case '+':
            changeZoom(0.25);
            break;
        case '-':
            changeZoom(-0.25);
            break;
        case 'Escape':
            closeModal('viewPDF');
            break;
    }
});
</script>