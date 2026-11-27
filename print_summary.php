<?php
require_once('TCPDF/tcpdf.php');
include("db_connection.php");

// Check connection
if (!$conn) {
    die("Connection failed: " . mysqli_connect_error());
}

// Get course from URL
$course = isset($_GET['course']) ? $_GET['course'] : '';
if ($course == 'AllEngineeringPrograms') {
    $course = 'All Engineering Programs';
}

class MYPDF extends TCPDF {
    public function Header() {       
        // Set font
        $this->SetFont('helvetica', 'B', 14);
        // Title
        $this->Cell(0, 15, 'University of San Carlos', 0, false, 'C', 0, '', 0, false, 'M', 'M');
        $this->Ln(6);
        $this->SetFont('helvetica', '', 12);
        $this->Cell(0, 15, 'School of Engineering', 0, false, 'C', 0, '', 0, false, 'M', 'M');
        $this->Ln(6);
        $this->Cell(0, 15, 'Community Extension Services', 0, false, 'C', 0, '', 0, false, 'M', 'M');
        $this->Ln(15);
    }

    public function Footer() {
        $this->SetY(-15);
        $this->SetFont('helvetica', 'I', 8);
        $this->Cell(0, 10, 'Page '.$this->getAliasNumPage().'/'.$this->getAliasNbPages(), 0, false, 'C');
    }
}

// Create new PDF document
$pdf = new MYPDF('L', PDF_UNIT, 'LEGAL', true, 'UTF-8', false);

// Set document information
$pdf->SetCreator(PDF_CREATOR);
$pdf->SetAuthor('USC CES');
$pdf->SetTitle('Summary of Students Participating in CES Events');

// Set margins
$pdf->SetMargins(15, 50, 15);
$pdf->SetHeaderMargin(PDF_MARGIN_HEADER);
$pdf->SetFooterMargin(PDF_MARGIN_FOOTER);

// Set auto page breaks
$pdf->SetAutoPageBreak(TRUE, PDF_MARGIN_BOTTOM);

// Add a page
$pdf->AddPage();

// Include the HTML content
ob_start();
include('print_summary_table.php');
$html = ob_get_clean();

// Write the HTML content to the PDF
$pdf->writeHTML($html, true, false, true, false, '');

// Close and output PDF document
$pdf->Output('Summary_of_Students_Participating_in_CES_Events.pdf', 'I');

// Close database connection
mysqli_close($conn);
?>