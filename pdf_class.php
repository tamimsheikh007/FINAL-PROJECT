<?php
// Simple PDF maker. Kono external library lagbe na.
// Shudhu text, rectangle ar line draw korte pare, report er jonno eta-i jotheshto.
// (Bangla font support nai, English text e kaj korbe)

class SimplePDF
{
    public $pages   = array();
    public $current = -1;
    public $width   = 595;     // A4 width
    public $height  = 842;     // A4 height

    // notun page shuru
    public function addPage()
    {
        $this->pages[] = "";
        $this->current = count($this->pages) - 1;
    }

    // text ke PDF er jonno ready kori
    private function clean($text)
    {
        $text = preg_replace('/[\r\n\t]+/', ' ', $text);
        $converted = @iconv("UTF-8", "windows-1252//TRANSLIT", $text);
        if ($converted === false)
        {
            $converted = preg_replace('/[^\x20-\x7E]/', '?', $text);
        }
        // \ ( ) PDF e special character, tai escape korte hoy
        return str_replace(array("\\", "(", ")"), array("\\\\", "\\(", "\\)"), $converted);
    }

    // text lekha ($y mane upor theke koto niche)
    public function text($x, $y, $text, $size = 10, $bold = false, $color = array(0, 0, 0))
    {
        $font = $bold ? "F2" : "F1";
        $py   = $this->height - $y;
        $this->pages[$this->current] .= $color[0] . " " . $color[1] . " " . $color[2] . " rg ";
        $this->pages[$this->current] .= "BT /" . $font . " " . $size . " Tf " . $x . " " . $py . " Td (" . $this->clean($text) . ") Tj ET\n";
    }

    // rang kora box
    public function rect($x, $y, $w, $h, $color)
    {
        $py = $this->height - $y - $h;
        $this->pages[$this->current] .= $color[0] . " " . $color[1] . " " . $color[2] . " rg ";
        $this->pages[$this->current] .= $x . " " . $py . " " . $w . " " . $h . " re f\n";
    }

    // line
    public function line($x1, $y1, $x2, $y2)
    {
        $py1 = $this->height - $y1;
        $py2 = $this->height - $y2;
        $this->pages[$this->current] .= "0.8 0.8 0.8 RG 0.5 w " . $x1 . " " . $py1 . " m " . $x2 . " " . $py2 . " l S\n";
    }

    // pura PDF file ta string hishebe banai
    public function getString()
    {
        $count = count($this->pages);
        $objs  = array();

        // object 1 = catalog, 2 = pages, 3 = normal font, 4 = bold font
        $objs[1] = "<< /Type /Catalog /Pages 2 0 R >>";

        $kids = "";
        for ($i = 0; $i < $count; $i++)
        {
            $kids .= (5 + $i * 2) . " 0 R ";
        }
        $objs[2] = "<< /Type /Pages /Kids [" . $kids . "] /Count " . $count . " >>";
        $objs[3] = "<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>";
        $objs[4] = "<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold /Encoding /WinAnsiEncoding >>";

        // proti page er jonno 2 ta object (page + content)
        for ($i = 0; $i < $count; $i++)
        {
            $page_id    = 5 + $i * 2;
            $content_id = 6 + $i * 2;
            $content    = $this->pages[$i];

            $objs[$page_id] = "<< /Type /Page /Parent 2 0 R /MediaBox [0 0 " . $this->width . " " . $this->height . "] "
                            . "/Resources << /Font << /F1 3 0 R /F2 4 0 R >> >> /Contents " . $content_id . " 0 R >>";
            $objs[$content_id] = "<< /Length " . strlen($content) . " >>\nstream\n" . $content . "endstream";
        }

        // file lekha shuru
        $pdf     = "%PDF-1.4\n";
        $offsets = array();
        foreach ($objs as $id => $body)
        {
            $offsets[$id] = strlen($pdf);
            $pdf .= $id . " 0 obj\n" . $body . "\nendobj\n";
        }

        // xref table (kon object file er kothay ache)
        $xref_pos = strlen($pdf);
        $total    = count($objs) + 1;
        $pdf .= "xref\n0 " . $total . "\n";
        $pdf .= "0000000000 65535 f \n";
        foreach ($offsets as $off)
        {
            $pdf .= sprintf("%010d 00000 n \n", $off);
        }
        $pdf .= "trailer\n<< /Size " . $total . " /Root 1 0 R >>\n";
        $pdf .= "startxref\n" . $xref_pos . "\n%%EOF";

        return $pdf;
    }
}
?>
