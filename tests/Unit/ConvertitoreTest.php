<?php

namespace Tests\Unit;

use App\Support\Wordpress\Convertitore;
use PHPUnit\Framework\TestCase;

class ConvertitoreTest extends TestCase
{
    protected function convertitore(): Convertitore
    {
        return new Convertitore(
            immagine: fn (int $id): ?string => $id === 404 ? null : "/storage/img-{$id}.jpg",
            link: fn (string $url): string => str_replace('https://volontariatomartinafranca.it', '', $url),
        );
    }

    public function test_page_builder_shortcodes_become_plain_html(): void
    {
        $risultato = $this->convertitore()->converti('[et_pb_section][vc_row css=".x{margin:0}"][vc_column width="1/2"][vc_custom_heading text="Chi siamo" font_container="tag:h2|text_align:center"][vc_column_text]Primo paragrafo
con a capo.

Secondo paragrafo.[/vc_column_text][cz_image id="cz_1" image="12"][/cz_image][vc_empty_space][/vc_column][/vc_row][/et_pb_section]');

        $this->assertSame(
            "<h2>Chi siamo</h2>\n<p>Primo paragrafo<br>\ncon a capo.</p>\n<p>Secondo paragrafo.</p>\n<p><img src=\"/storage/img-12.jpg\" alt=\"\"></p>",
            $risultato->html,
        );
    }

    public function test_styles_spans_and_facebook_emoji_are_removed(): void
    {
        $html = $this->convertitore()->converti('<div class="x" dir="auto"><p style="text-align: center"><span style="color:#000">Ciao</span><img src="https://static.xx.fbcdn.net/emoji.png" alt="?"> <a href="https://volontariatomartinafranca.it/aida/chi-siamo/" target="_blank" class="btn">qui</a></p></div><p>&nbsp;</p>')->html;

        $this->assertSame('<p>Ciao <a href="/aida/chi-siamo/">qui</a></p>', $html);
    }

    public function test_galleries_buttons_and_maps_are_extracted(): void
    {
        $mappa = '#E-8_'.base64_encode(rawurlencode('<iframe src="https://www.google.com/maps/embed?pb=!2d17.32!3d40.70" width="600"></iframe>'));

        $risultato = $this->convertitore()->converti('[vc_row][vc_column][vc_btn title="Vai alla galleria" link="url:https%3A%2F%2Fvolontariatomartinafranca.it%2Faida%2Fgalleria%2F|title:x||"][vc_gallery images="5,6,404"][vc_gmaps link="'.$mappa.'"][/vc_column][/vc_row]');

        $this->assertSame('<p><a href="/aida/galleria/">Vai alla galleria</a></p>', $risultato->html);
        $this->assertSame([5, 6, 404], $risultato->galleria);
        $this->assertSame('https://www.google.com/maps/embed?pb=!2d17.32!3d40.70', $risultato->mappa);
    }

    public function test_inline_galleries_for_pages_and_commented_html(): void
    {
        $risultato = $this->convertitore()->converti('Testo <!--<strong>Tel.:</strong> +39 ----- -->[gallery ids="7,404"] [1] resta', galleriaInline: true);

        $this->assertStringContainsString('<img src="/storage/img-7.jpg" alt="">', $risultato->html);
        $this->assertStringNotContainsString('Tel.', $risultato->html);
        $this->assertStringContainsString('[1] resta', $risultato->html);
        $this->assertSame([], $risultato->galleria);
    }
}
