# GouveaTech QR Code

[![CI](https://github.com/gouveatech/qrcode/actions/workflows/ci.yml/badge.svg)](https://github.com/gouveatech/qrcode/actions/workflows/ci.yml)
[![Licença: source-available](https://img.shields.io/badge/licen%C3%A7a-source--available-orange.svg)](LICENSE)

Biblioteca PHP leve e independente de framework para gerar QR Codes, com nível de correção de erros configurável, escolha automática de versão, saída em SVG e PNG e nenhuma dependência de pacotes em tempo de execução.

[Read in English](README.md)

- PHP 8.1 a 8.5. Nenhum pacote em tempo de execução. O codificador e o SVG usam só o núcleo do PHP; o PNG não precisa de GD nem de Imagick.
- QR Code Model 2, versões 1 a 40, níveis L, M, Q e H, modos numérico, alfanumérico e byte, UTF-8 com ECI, as oito máscaras.
- Conferido módulo a módulo com codificadores independentes e decodificado por dois leitores independentes (veja [Interoperabilidade](#interoperabilidade)).

> **Situação:** a série 0.1.x é pré-lançamento. A API ainda pode mudar antes da 1.0.

## Instalação

```bash
composer require gouveatech/qrcode:^0.2.0
```

## Início rápido

```php
<?php

require __DIR__ . '/vendor/autoload.php';

use GouveaTech\QrCode\QrCode;

$qr = QrCode::encode('https://gouveatech.dev.br');

$svg = $qr->toSvg();   // a standalone <svg> document
$png = $qr->toPng();   // the bytes of a PNG file

echo $qr->version(), ' ', $qr->errorCorrection()->value, ' ', $qr->mode()->value, ' ', $qr->matrix()->size(), "\n";
echo substr($svg, 0, 4), ' ', substr($png, 1, 3), "\n";
```

```text
2 M byte 25
<svg PNG
```

A biblioteca devolve strings; gravar ou enviar é tarefa da aplicação (`Content-Type: image/svg+xml` ou `image/png`). Ela codifica texto: nunca abre, resolve nem valida uma URL.

## Opções

```php
<?php

require __DIR__ . '/vendor/autoload.php';

use GouveaTech\QrCode\ErrorCorrectionLevel;
use GouveaTech\QrCode\QrCode;
use GouveaTech\QrCode\QrCodeOptions;

$qr = QrCode::encode('ORDER 4815', new QrCodeOptions(
    errorCorrection: ErrorCorrectionLevel::High,
    version: 4,   // null: the smallest that fits
    mask: 3,      // null: the one with the lowest penalty
));

printf("version %d, level %s, mask %d, %s\n", $qr->version(), $qr->errorCorrection()->value, $qr->mask(), $qr->mode()->value);
```

```text
version 4, level H, mask 3, alphanumeric
```

As mesmas opções com o construtor imutável:

```php
<?php

require __DIR__ . '/vendor/autoload.php';

use GouveaTech\QrCode\EncodingMode;
use GouveaTech\QrCode\ErrorCorrectionLevel;
use GouveaTech\QrCode\QrCodeBuilder;

$labels = QrCodeBuilder::create()->errorCorrection(ErrorCorrectionLevel::Quartile)->mode(EncodingMode::Byte);

echo $labels->encode('1234567890')->mode()->value, "\n";
```

```text
byte
```

| Nível | Codewords recuperáveis (aproximadamente) | Uso típico |
|---|---|---|
| `Low` (L) | 7% | telas, conteúdo longo |
| `Medium` (M), padrão | 15% | uso geral |
| `Quartile` (Q) | 25% | impressos sujeitos a dano |
| `High` (H) | 30% | ambientes agressivos; é o que menos cabe |

O nível pedido é usado exatamente: nunca é aumentado ou reduzido sem avisar.

## Modos e UTF-8

Um símbolo tem um único segmento de dados, portanto um modo para todo o conteúdo:

| Conteúdo | Modo |
|---|---|
| só `0-9` | numérico |
| só `0-9 A-Z`, espaço e `$ % * + - . / :` | alfanumérico |
| qualquer outra coisa (minúsculas, acentos, binário) | byte |

**Não há otimização por segmentos:** um número longo dentro de um texto em minúsculas é codificado em modo byte junto com o resto.

No modo byte, quando o dado é UTF-8 bem formado com caracteres fora do ASCII, um cabeçalho ECI (atribuição 26) declara UTF-8. `EciMode::Utf8` declara sempre; `EciMode::None`, nunca. Leitores muito antigos podem ignorar o ECI; sem ele, a maioria dos leitores de celular presume UTF-8.

```php
<?php

require __DIR__ . '/vendor/autoload.php';

use GouveaTech\QrCode\EciMode;
use GouveaTech\QrCode\QrCode;
use GouveaTech\QrCode\QrCodeOptions;

var_export(QrCode::encode('café')->usesEci());
echo "\n";
var_export(QrCode::encode('café', new QrCodeOptions(eci: EciMode::None))->usesEci());
echo "\n";
```

```text
true
false
```

## Renderização

```php
<?php

require __DIR__ . '/vendor/autoload.php';

use GouveaTech\QrCode\QrCode;
use GouveaTech\QrCode\Renderer\PngRenderer;
use GouveaTech\QrCode\Renderer\SvgRenderer;

$qr = QrCode::encode('colours and sizes');

$svg = new SvgRenderer(scale: 6, margin: 4, foreground: '#0b3d91', background: '#fff4d6');
$png = new PngRenderer(scale: 10);

echo $svg->pixelSize($qr->matrix()), ' ', $png->pixelSize($qr->matrix()), "\n";
echo strlen($qr->toSvg($svg)) > 0 && strlen($qr->toPng($png)) > 0 ? "ok\n" : "empty\n";
```

```text
198 330
ok
```

| Configuração | Padrão | Limites |
|---|---|---|
| `scale` (pixels por módulo) | 8 | 1 a 100 |
| `margin` (quiet zone, em módulos) | 4 | 0 a 100 |
| `foreground`, `background` | `#000000`, `#ffffff` | `#rgb` ou `#rrggbb` |
| lado da imagem | | no máximo 8192 pixels (`RenderException`) |

A especificação exige quiet zone de quatro módulos; só reduza se a página em volta já garantir o espaço. Os módulos precisam ser mais escuros que o fundo, com contraste de pelo menos 3:1, senão é lançada `InvalidOptionException`. Isso recusa símbolos claramente ilegíveis ou invertidos; não substitui o teste na sua impressora e nas câmeras.

O **PNG** é escrito pela própria biblioteca (1 bit por pixel, paleta de duas cores). Com `ext-zlib` os dados são comprimidos; sem ela, ou com `compress: false`, ficam sem compressão: a mesma imagem, arquivo maior. O **SVG** tem um retângulo e um caminho, só com números e as duas cores validadas; o dado codificado nunca aparece nele. Logotipos e formatos decorativos de módulo não são suportados.

### Terminal

```php
<?php

require __DIR__ . '/vendor/autoload.php';

use GouveaTech\QrCode\QrCode;
use GouveaTech\QrCode\Renderer\TextRenderer;

echo substr_count(QrCode::encode('42')->toText(), "\n"), " lines of half blocks\n";
echo substr_count(QrCode::encode('42')->toText(new TextRenderer(margin: 2, ascii: true)), "\n"), " lines of ## characters\n";
```

```text
15 lines of half blocks
25 lines of ## characters
```

Em terminal de fundo escuro use `new TextRenderer(invert: true)`, para o símbolo continuar com módulos escuros sobre área clara.

### Renderizador próprio

```php
<?php

require __DIR__ . '/vendor/autoload.php';

use GouveaTech\QrCode\QrCode;
use GouveaTech\QrCode\QrMatrix;
use GouveaTech\QrCode\Renderer\RendererInterface;

$counter = new class () implements RendererInterface {
    public function render(QrMatrix $matrix): string
    {
        $dark = 0;
        foreach ($matrix->rows() as $row) {
            $dark += count(array_filter($row));
        }

        return sprintf('%d x %d, %d dark modules', $matrix->size(), $matrix->size(), $dark);
    }
};

echo QrCode::encode('custom')->render($counter), "\n";
```

```text
21 x 21, 222 dark modules
```

`$qr->matrix()->isDark($x, $y)` dá cada módulo; a matriz não inclui a quiet zone.

## Capacidade

Caracteres que cabem (bytes no modo byte). A tabela completa de qualquer versão vem de `QrCode::capacity()`.

```php
<?php

require __DIR__ . '/vendor/autoload.php';

use GouveaTech\QrCode\EncodingMode;
use GouveaTech\QrCode\ErrorCorrectionLevel;
use GouveaTech\QrCode\QrCode;

foreach ([1, 10, 25, 40] as $version) {
    foreach (ErrorCorrectionLevel::cases() as $level) {
        printf(
            "%2d-%s  numeric %4d  alphanumeric %4d  byte %4d\n",
            $version,
            $level->value,
            QrCode::capacity($version, $level, EncodingMode::Numeric),
            QrCode::capacity($version, $level, EncodingMode::Alphanumeric),
            QrCode::capacity($version, $level, EncodingMode::Byte),
        );
    }
}
```

```text
 1-L  numeric   41  alphanumeric   25  byte   17
 1-M  numeric   34  alphanumeric   20  byte   14
 1-Q  numeric   27  alphanumeric   16  byte   11
 1-H  numeric   17  alphanumeric   10  byte    7
10-L  numeric  652  alphanumeric  395  byte  271
10-M  numeric  513  alphanumeric  311  byte  213
10-Q  numeric  364  alphanumeric  221  byte  151
10-H  numeric  288  alphanumeric  174  byte  119
25-L  numeric 3057  alphanumeric 1853  byte 1273
25-M  numeric 2395  alphanumeric 1451  byte  997
25-Q  numeric 1718  alphanumeric 1041  byte  715
25-H  numeric 1286  alphanumeric  779  byte  535
40-L  numeric 7089  alphanumeric 4296  byte 2953
40-M  numeric 5596  alphanumeric 3391  byte 2331
40-Q  numeric 3993  alphanumeric 2420  byte 1663
40-H  numeric 3057  alphanumeric 1852  byte 1273
```

Com o cabeçalho UTF-8 a capacidade em bytes fica um ou dois bytes menor (`capacity(..., eci: true)`). Versões grandes têm módulos pequenos: imprima em tamanho suficiente para a câmera.

## Erros

```php
<?php

require __DIR__ . '/vendor/autoload.php';

use GouveaTech\QrCode\Exception\QrCodeException;
use GouveaTech\QrCode\QrCode;

try {
    QrCode::encode(str_repeat('x', 3000));
} catch (QrCodeException $exception) {
    echo basename(str_replace('\\', '/', $exception::class)), ': ', $exception->getMessage(), "\n";
}
```

```text
CapacityExceededException: The data does not fit in any version with this error correction level.
```

| Exceção | Quando |
|---|---|
| `InvalidDataException` | dado vazio, ou incompatível com o modo ou a política de ECI pedidos |
| `CapacityExceededException` | o dado não cabe |
| `InvalidOptionException` | versão, máscara, escala, margem ou cor fora do permitido |
| `RenderException` | a imagem passaria de 8192 pixels |

Todas implementam `QrCodeException`. As mensagens nunca contêm o dado.

## Casos de uso

Arquivos executáveis em [`examples/`](examples): URL, texto simples e UTF-8, contato vCard, configuração Wi-Fi, identificadores de produto e de documento e um "copia e cola" Pix.

O exemplo Pix apenas desenha uma string que **outro componente já montou**. A biblioteca não monta nem valida BR Code, não confere chave nem valor e não fala com bancos: um QR Code legível não diz nada sobre a legitimidade de um pagamento.

## Interoperabilidade

Resultados de 16/12/2026, repetidos na CI ([`tools/interop/`](tools/interop)):

| Verificação | Ferramenta | Resultado |
|---|---|---|
| Módulo a módulo, versões 1 a 40, quatro níveis, três modos, cheios e com preenchimento, oito máscaras, ECI | segno 1.6.6 e python-qrcode 8.3 | 837 de 837 idênticas |
| Capacidades das versões 1 a 40 | tabelas de versão da DENSO WAVE | 160 de 160 linhas idênticas |
| Decodificação de PNG, SVG e texto de terminal, bytes exatos | ZXing-C++ 3.2.2 | 303 de 303 |
| Os mesmos símbolos | ZBar (pyzbar 0.1.9) | 302 de 303 |

O único símbolo que o ZBar não devolve byte a byte contém dados binários arbitrários, que a interface dele converte para texto. Esses leitores são ferramentas de desenvolvimento, não dependências. A leitura com câmera de celular, em papel ou tela, não fez parte destes testes.

## Limitações

- Sem modo Kanji, Micro QR, rMQR, Structured Append, FNC1/GS1 ou ECI diferente de UTF-8.
- Um segmento por símbolo (sem otimização com modos misturados).
- A escolha automática de máscara segue a nossa leitura das regras de penalidade; outro gerador pode escolher outra máscara para o mesmo dado. Os dois símbolos são válidos.
- Sem decodificação, logotipos, módulos arredondados ou coloridos e sem transparência.

## Segurança e privacidade

Sem rede, arquivo, processo, log ou telemetria. A entrada é limitada (7089 bytes) antes de qualquer trabalho, e as imagens têm tamanho limitado (8192 pixels de lado). O objeto do símbolo não guarda o dado como texto. Não trate como confiável o conteúdo de um código lido. Veja [SECURITY.md](SECURITY.md).

## Referências

Fontes, versões e decisões de projeto: [docs/REFERENCES.md](docs/REFERENCES.md) e [docs/ARCHITECTURE.md](docs/ARCHITECTURE.md). "QR Code" é marca registrada da DENSO WAVE INCORPORATED. Este projeto não é afiliado à DENSO WAVE nem à ISO.

## Licença

A versão `0.2.0` é source-available sob a Licença MIT, Commons Clause 1.0 e o GouveaTech Commercial Integration and Attribution Addendum 1.0. Ela permite uso gratuito, estudo, modificação, redistribuição e integração em softwares comerciais e SaaS pago com funcionalidade independente substancial, inclusive quando QR Code contribui substancialmente para o valor do produto. A venda ou hospedagem do próprio QR Code, ou de derivado substancialmente equivalente com nome alterado ou modificações mecânicas, continua restrita. Preserve os avisos originais e identifique a autoria corretamente. A versão publicada `v0.1.0` permanece sob os termos MIT originais. Esta não é uma licença Open Source aprovada pela OSI. Veja [LICENSE](LICENSE).
