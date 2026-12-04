<?php

declare(strict_types=1);

namespace Tests\Synolia\SyliusSchedulerCommandPlugin\PHPUnit\Translation;

use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Translation\TranslatorBagInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

final class TranslationKeysTest extends KernelTestCase
{
    #[DataProvider('keyAndLocaleProvider')]
    public function testTheKeysTranslatedInTheCodeAreDefinedInEachLocaleOfThePlugin(string $key, string $locale): void
    {
        $translator = self::getContainer()->get(TranslatorInterface::class);
        self::assertInstanceOf(TranslatorBagInterface::class, $translator);

        // defines() ignores the fallback locale: a key missing in French must not pass thanks to English
        self::assertTrue(
            $translator->getCatalogue($locale)->defines($key),
            \sprintf('The key "%s" is not translated in "%s".', $key, $locale),
        );
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function keyAndLocaleProvider(): iterable
    {
        $root = \dirname(__DIR__, 3);

        $keys = [];
        /** @var \SplFileInfo $file */
        foreach (new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($root . '/src')) as $file) {
            if ('php' === $file->getExtension() && 0 < \preg_match_all("/->trans\\('([^']+)'/", (string) \file_get_contents($file->getPathname()), $matches)) {
                \array_push($keys, ...$matches[1]);
            }
        }

        foreach ((array) \glob($root . '/translations/messages.*.yml') as $file) {
            $locale = \explode('.', \basename((string) $file))[1];
            foreach (\array_unique($keys) as $key) {
                yield \sprintf('%s (%s)', $key, $locale) => [$key, $locale];
            }
        }
    }
}
