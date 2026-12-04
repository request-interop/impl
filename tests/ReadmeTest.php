<?php
declare(strict_types=1);

namespace RequestInterop\Impl;

class ReadmeTest extends \PHPUnit\Framework\TestCase
{
    public function testExamplesParse() : void
    {
        $readme = (string) file_get_contents(
            dirname(__DIR__) . DIRECTORY_SEPARATOR . 'README.md',
        );

        preg_match_all('/```php\n(.*?)```/s', $readme, $matches);
        $this->assertCount(2, $matches[1]);

        foreach ($matches[1] as $example) {
            // throws a ParseError on a syntax error
            $this->assertNotEmpty(
                token_get_all("<?php\n" . $example, TOKEN_PARSE),
            );
        }
    }
}
