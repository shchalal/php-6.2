<?php
declare(strict_types=1);

namespace Tests;

use App\UsersTableWrapper;
use InvalidArgumentException;
use OutOfBoundsException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class UsersTableWrapperTest extends TestCase
{
    #[DataProvider('providerInsertSuccess')]
    public function testInsertSuccess(array $values, array $expectedSubset): void
    {
        $t = new UsersTableWrapper();
        $t->insert($values);
        $rows = $t->get();

        $this->assertCount(1, $rows);
        $this->assertSame(1, $rows[0]['id']);
        foreach ($expectedSubset as $k => $v) {
            $this->assertSame($v, $rows[0][$k]);
        }
    }

    public static function providerInsertSuccess(): array
    {
        return [
            'min' => [
                ['name' => 'Alice', 'email' => 'a@ex.com'],
                ['name' => 'Alice', 'email' => 'a@ex.com', 'age' => null],
            ],
            'age as string' => [
                ['name' => 'Bob', 'email' => 'b@ex.com', 'age' => '30'],
                ['name' => 'Bob', 'email' => 'b@ex.com', 'age' => 30],
            ],
        ];
    }

    #[DataProvider('providerInsertInvalid')]
    public function testInsertInvalid(array $values): void
    {
        $this->expectException(InvalidArgumentException::class);
        (new UsersTableWrapper())->insert($values);
    }

    public static function providerInsertInvalid(): array
    {
        return [
            'no name'  => [['email' => 'x@ex.com']],
            'no email' => [['name'  => 'X']],
        ];
    }

    #[DataProvider('providerUpdateSuccess')]
    public function testUpdateSuccess(array $initial, int $id, array $update, array $expected): void
    {
        $t = new UsersTableWrapper();
        foreach ($initial as $row) {
            $t->insert($row);
        }
        $this->assertSame($expected, $t->update($id, $update));
    }

    public static function providerUpdateSuccess(): array
    {
        return [
            'rename' => [
                [
                    ['name' => 'Alice', 'email' => 'a@ex.com'],
                ],
                1,
                ['name' => 'Alicia'],
                ['id' => 1, 'name' => 'Alicia', 'email' => 'a@ex.com', 'age' => null],
            ],
            'age+email' => [
                [
                    ['name' => 'Bob',   'email' => 'b@ex.com', 'age' => 20],
                    ['name' => 'Carol', 'email' => 'c@ex.com'],
                ],
                2,
                ['age' => 33, 'email' => 'carol@ex.com'],
                ['id' => 2, 'name' => 'Carol', 'email' => 'carol@ex.com', 'age' => 33],
            ],
            'ignore unknown & id' => [
                [
                    ['name' => 'Dan', 'email' => 'd@ex.com'],
                ],
                1,
                ['foo' => 1, 'id' => 99, 'age' => '42'],
                ['id' => 1, 'name' => 'Dan', 'email' => 'd@ex.com', 'age' => 42],
            ],
        ];
    }

    #[DataProvider('providerUpdateNotFound')]
    public function testUpdateNotFound(int $id): void
    {
        $t = new UsersTableWrapper();
        $t->insert(['name' => 'X', 'email' => 'x@ex.com']);
        $this->expectException(OutOfBoundsException::class);
        $t->update($id, ['name' => 'Nope']);
    }

    public static function providerUpdateNotFound(): array
    {
        return [[2], [999]];
    }

    #[DataProvider('providerDeleteSuccess')]
    public function testDeleteSuccess(array $initial, int $id, array $remainingIds): void
    {
        $t = new UsersTableWrapper();
        foreach ($initial as $row) {
            $t->insert($row);
        }
        $t->delete($id);
        $this->assertSame($remainingIds, array_map(fn ($r) => $r['id'], $t->get()));
    }

    public static function providerDeleteSuccess(): array
    {
        return [
            'only row' => [
                [
                    ['name' => 'A', 'email' => 'a@ex.com'],
                ],
                1,
                [],
            ],
            'middle' => [
                [
                    ['name' => 'A', 'email' => 'a@ex.com'],
                    ['name' => 'B', 'email' => 'b@ex.com'],
                    ['name' => 'C', 'email' => 'c@ex.com'],
                ],
                2,
                [1, 3],
            ],
        ];
    }

    #[DataProvider('providerDeleteNotFound')]
    public function testDeleteNotFound(int $id): void
    {
        $t = new UsersTableWrapper();
        $t->insert(['name' => 'A', 'email' => 'a@ex.com']);
        $this->expectException(OutOfBoundsException::class);
        $t->delete($id);
    }

    public static function providerDeleteNotFound(): array
    {
        return [[2], [100]];
    }

    public function testGetOrder(): void
    {
        $t = new UsersTableWrapper();
        $t->insert(['name' => 'A', 'email' => 'a@ex.com']);
        $t->insert(['name' => 'B', 'email' => 'b@ex.com']); 
        $t->delete(1);
        $t->insert(['name' => 'C', 'email' => 'c@ex.com']); 

        $this->assertSame([2, 3], array_map(fn ($r) => $r['id'], $t->get()));
    }
}
