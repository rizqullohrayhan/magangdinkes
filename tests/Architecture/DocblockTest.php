<?php

namespace Tests\Architecture;

use PhpParser\Node\Stmt\ClassLike;
use PhpParser\Node\Stmt\Function_;
use PhpParser\NodeFinder;
use PhpParser\NodeTraverser;
use PhpParser\NodeVisitor\NameResolver;
use PhpParser\ParserFactory;
use PHPUnit\Framework\TestCase;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use ReflectionClass;

/** Enforces the docblock requirement for declarations in application source. */
final class DocblockTest extends TestCase
{
    /** Exact declaration names granted an exemption. */
    private const EXEMPT_DECLARATIONS = [];

    /** Report every undocumented application declaration in one test failure. */
    public function test_application_declarations_have_docblocks(): void
    {
        $appPath = dirname(__DIR__, 2).'/app';
        $files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($appPath));
        $parser = (new ParserFactory)->createForHostVersion();
        $traverser = new NodeTraverser(new NameResolver(null, ['replaceNodes' => false]));
        $finder = new NodeFinder;
        $missing = [];
        $typeCount = 0;

        foreach ($files as $file) {
            if (! $file->isFile() || $file->getExtension() !== 'php') {
                continue;
            }

            $nodes = $traverser->traverse($parser->parse(file_get_contents($file->getPathname())) ?? []);
            foreach ($finder->findInstanceOf($nodes, ClassLike::class) as $type) {
                $typeCount++;
                // Anonymous classes have no autoloadable name for reflection.
                $name = isset($type->namespacedName) ? $type->namespacedName->toString() : null;
                $reflection = $name === null ? null : new ReflectionClass($name);
                $name ??= $file->getPathname().':'.$type->getStartLine();

                if (! ($reflection === null ? $type->getDocComment() : $reflection->getDocComment())) {
                    $missing[] = $name;
                }

                // Source declarations exclude inherited methods, trait imports and implicit enum methods.
                foreach ($type->getMethods() as $method) {
                    $methodName = $method->name->toString();
                    $docblock = $reflection === null
                        ? $method->getDocComment()
                        : $reflection->getMethod($methodName)->getDocComment();
                    if (! $docblock) {
                        $missing[] = "{$name}::{$methodName}()";
                    }
                }
            }

            foreach ($finder->findInstanceOf($nodes, Function_::class) as $function) {
                if ($function->getDocComment() === null) {
                    $missing[] = $function->namespacedName->toString().'()';
                }
            }
        }

        self::assertGreaterThan(0, $typeCount, 'No application types were discovered.');
        $missing = array_values(array_diff($missing, self::EXEMPT_DECLARATIONS));
        sort($missing);
        self::assertSame([], $missing, "Missing application docblocks:\n".implode("\n", $missing));
    }
}
