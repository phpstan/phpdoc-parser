<?php declare(strict_types = 1);

namespace PHPStan\PhpDocParser\Lexer;

use PHPStan\PhpDocParser\ParserConfig;
use PHPUnit\Framework\TestCase;
use function setlocale;
use const LC_CTYPE;

class LocaleTest extends TestCase
{

	/**
	 * Parsing should be independent of locale.
	 * We test that parsing under the 'C' locale is the same as under turkish locale.
	 * Turkish uses dotted and dotless I and therefore can break case insensitive parsing (issue #361).
	 *
	 * @dataProvider provideLocaleSensitiveInputs
	 */
	public function testTokensAreIndependentOfLocale(string $input): void
	{
		$originalLocale = setlocale(LC_CTYPE, '0');
		self::assertIsString($originalLocale);
		try {
			setlocale(LC_CTYPE, 'C');
			$lexer = new Lexer(new ParserConfig([]));
			$parsedWithCLocale = $lexer->tokenize($input);

			if (setlocale(LC_CTYPE, 'tr_TR.UTF-8', 'tr_TR.utf8', 'Turkish_Turkey.1254') === false) {
				self::markTestSkipped('Turkish locale is not installed.');
			}
			self::assertSame($parsedWithCLocale, $lexer->tokenize($input));
		} finally {
			setlocale(LC_CTYPE, $originalLocale);
		}
	}

	/**
	 * @return array<string, array{string}>
	 */
	public function provideLocaleSensitiveInputs(): array
	{
		return [
			'original regression' => ['/** @param array{contentId: string} $var */'],
			'tags and identifiers' => ['@PARAM @Vendor:Tag @Doctrine\\Name ABC xyz I i'],
			'variables and references' => ['$VAR $var $this $THIS $thisI & $this & $THIS & $var'],
			'numbers' => ['0b10 0B10 0o7 0O7 0xAf 0XAF 1e2 1E2 1.0E-2'],
			'whitespace' => ["/** \t\r\n */"],
			'high bytes' => ["/** \x80\xff */"],
			'non-breaking space byte' => ["/** \xA0int */"],
			'reference with vertical tab' => ["& \x0B\$var"],
			'reference with form feed' => ["& \x0C\$var"],
		];
	}

}
