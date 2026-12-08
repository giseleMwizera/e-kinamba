<?php

declare(strict_types=1);

namespace App\Core;

/**
 * Shared list answer for GET endpoints: optional search (?q=) and optional pagination
 * (?page=1&per_page=20, at most 100). Without ?page the whole list comes back, like before.
 * With ?page the answer also has "pagination" {page, per_page, total, pages}.
 */
final class Listing
{
    public const PER_PAGE_DEFAULT = 20;
    public const PER_PAGE_MAX = 100;

    /**
     * Add "( col1 LIKE ? OR col2 LIKE ? … )" for ?q= to $where/$params. Does nothing when q is empty.
     * @param string[] $columns SQL columns to search in
     */
    public static function search(Request $r, array $columns, array &$where, array &$params): void
    {
        $q = trim((string) $r->query('q', ''));
        if ($q === '' || !$columns) {
            return;
        }
        $like = '%' . str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], mb_substr($q, 0, 100)) . '%';
        $where[] = '(' . implode(' OR ', array_map(fn ($c) => "{$c} LIKE ?", $columns)) . ')';
        foreach ($columns as $_) {
            $params[] = $like;
        }
    }

    /**
     * Run the list query and send it. Ends the request.
     * $select: "SELECT … " part, $from: "FROM … JOIN …", $where: conditions joined with AND,
     * $groupBy / $orderBy: optional SQL tails. $map: optional function applied to every row.
     */
    public static function send(
        Request $r,
        string $key,
        string $select,
        string $from,
        array $where,
        array $params,
        string $orderBy,
        string $groupBy = '',
        ?callable $map = null
    ): void {
        $whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';
        $sql = "{$select} {$from} {$whereSql} {$groupBy} ORDER BY {$orderBy}";
        $rows = fn (array $list) => $map ? array_map($map, $list) : $list;

        if ($r->query('page') === null) {
            Response::ok([$key => $rows(Database::select($sql, $params))]);
        }

        $page    = max(1, (int) $r->query('page', 1));
        $perPage = min(self::PER_PAGE_MAX, max(1, (int) $r->query('per_page', self::PER_PAGE_DEFAULT)));
        $countSql = $groupBy !== ''
            ? "SELECT COUNT(*) AS n FROM (SELECT 1 {$from} {$whereSql} {$groupBy}) t"
            : "SELECT COUNT(*) AS n {$from} {$whereSql}";
        $total  = (int) (Database::selectOne($countSql, $params)['n'] ?? 0);
        $offset = ($page - 1) * $perPage;

        Response::ok([
            $key         => $rows(Database::select("{$sql} LIMIT {$perPage} OFFSET {$offset}", $params)),
            'pagination' => ['page' => $page, 'per_page' => $perPage, 'total' => $total, 'pages' => (int) ceil($total / $perPage)],
        ]);
    }
}
