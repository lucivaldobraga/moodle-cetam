<?php
defined('MOODLE_INTERNAL') || die();
require_once $CFG->libdir . '/pdflib.php';
class portal_service_document extends pdf {
    public string $documenttitle = '';
    public string $department = '';
    public bool $demonstration = false;
    public function Header() {
        global $CFG;
        $assets = is_dir($CFG->dirroot.'/portal-assets') ? '/portal-assets/' : '/cetam-assets/';
        $logo=$CFG->dirroot.$assets.'portal-ead-logo.png';
        if(is_file($logo)){$this->Image($logo,18,15,46);}
        $this->SetXY(100,17);$this->SetFont('helvetica','',8);$this->SetTextColor(91,108,125);
        $this->Cell(92,6,$this->department,0,0,'R');
        $this->SetDrawColor(216,225,233);$this->Line(18,35,192,35);
        $this->SetXY(18,43);$this->SetFont('freesans','B',17);$this->SetTextColor(29,52,77);
        $this->MultiCell(174,8,$this->documenttitle,0,'L',false,1,'','',true,0,false,true,20,'T',true);
        if($this->demonstration){$this->SetXY(18,65);$this->SetFont('helvetica','B',8);$this->SetTextColor(116,67,29);$this->Cell(174,6,'DEMONSTRAÇÃO - SEM VALOR PARA PAGAMENTO OU COMPROVAÇÃO',0,0);}
    }
    public function Footer() {
        global $CFG;
        $this->SetY(-18);$this->SetDrawColor(216,225,233);$this->Line(18,$this->GetY(),192,$this->GetY());
        $this->SetY(-15);$this->SetFont('helvetica','',8);$this->SetTextColor(91,108,125);
        $this->Cell(135,6,'Portal EaD | '.parse_url($CFG->wwwroot,PHP_URL_HOST),0,0);
        $this->Cell(39,6,$this->getAliasNumPage().' / '.$this->getAliasNbPages(),0,0,'R');
    }
}
