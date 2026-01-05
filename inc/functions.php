<?php

function get_ctx() {
    $opts = [
        'http' => ['timeout' => 20, 'user_agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/91.0.4472.124 Safari/537.36'],
        'ssl'  => ['verify_peer' => false, 'verify_peer_name' => false]
    ];
    if (gethostname() === 'webetu' || strpos($_SERVER['HTTP_HOST'] ?? '', 'univ-lorraine.fr') !== false) {
        $opts['http']['proxy'] = 'tcp://www-cache:3128';
        $opts['http']['request_fulluri'] = true;
    }
    return stream_context_create($opts);
}

function fetch($url, $ctx) { 
    return @file_get_contents($url, false, $ctx); 
}

function transform($xml, $xsl_file) {
    if (!$xml) return "<div class='error'>Données indisponibles ($xsl_file).</div>";
    
    if ($xsl_file === 'atmo.xsl' && !class_exists('XSLTProcessor')) {
        return transform_atmo_fallback($xml);
    }
    
    $proc = new XSLTProcessor();
    $xslDoc = @simplexml_load_file($xsl_file);
    if (!$xslDoc) return "<div class='error'>Erreur XSL: $xsl_file non trouvé.</div>";
    $proc->importStylesheet($xslDoc);
    $xmlObj = is_string($xml) ? @simplexml_load_string($xml) : $xml;
    if (!$xmlObj) return "<div class='error'>Données XML corrompues.</div>";
    return $proc->transformToXML($xmlObj);
}

function transform_atmo_fallback($xml) {
    $xmlObj = is_string($xml) ? @simplexml_load_string($xml) : $xml;
    if (!$xmlObj) return '';
    
    $today = (string)$xmlObj->today;
    $selected = null;
    
    foreach ($xmlObj->features->feature as $feature) {
        if ((string)$feature->date_ech === $today) {
            $selected = $feature;
            break;
        }
    }
    if (!$selected && isset($xmlObj->features->feature[0])) {
        $selected = $xmlObj->features->feature[0];
    }
    
    if (!$selected) return '';
    
    $code = intval($selected->code_qual);
    $class = $code <= 2 ? 'aq-good' : ($code <= 4 ? 'aq-moderate' : ($code <= 6 ? 'aq-poor' : 'aq-extreme'));
    $color = htmlspecialchars($selected->coul_qual);
    
    return sprintf(
        '<section class="section air-quality-section">
            <div class="air-card %s" style="border-left-color: %s">
                <div class="air-info">
                    <h2>Qualité de l\'Air - %s</h2>
                    <p>Indice Atmo : <strong>%s</strong> • Nancy, le %s</p>
                </div>
                <div class="air-badge" style="color: %s; border-color: %s">%s</div>
            </div>
        </section>',
        $class, $color,
        htmlspecialchars($selected->lib_qual),
        $code,
        htmlspecialchars($selected->date_formatted),
        $color, $color, $code
    );
}
