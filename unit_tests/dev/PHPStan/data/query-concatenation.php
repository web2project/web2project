<?php
/**
 * Calls for QueryConcatenationRuleTest. Not analysed by the project's own
 *   PHPStan run (see phpstan.neon.dist): some of them are meant to fail.
 */

/**
 * @param string $name
 * @param int $id
 * @param array<int> $ids
 * @param array<string> $names
 * @param 'ASC'|'DESC' $dir
 * @param numeric-string $number
 */
function query_concatenation_cases(w2p_Database_Query $q, $name, $id, array $ids, array $names, $dir, $number, $untyped): void
{
    $q->addWhere('contact_id = ' . $id);
    $q->addWhere('contact_name = ' . $q->quote($name));
    $q->addWhere('contact_name LIKE ' . $q->quoteLike($name));
    $q->addWhere('contact_id IN (' . implode(',', $ids) . ')');
    $q->addWhere('contact_id = ' . (int) $name);
    $q->addWhere('contact_id = ' . intval($untyped));
    $q->addWhere(w2PsafeIdentifier($name) . ' = 1');
    $q->addWhere("contact_id = $id");
    $q->addWhere('contact_id = ' . $number);
    $q->addWhere('contact_owner = ' . ($id ? $id : 0));
    $q->addOrder('contact_name ' . $dir);
    $q->addWhere('contact_name = ' . 'literal');
    $q->addWhere($name);
    $q->addOrder(w2PsafeOrderBy($name, 'contact_name') . ' ' . $dir);
    $q->addWhere('contact_updated < ' . $q->dbfnNow());
    $q->addWhere("contact_updated < '" . gmdate('Y-m-d H:i:s') . "'");
    $q->addWhere("contact_updated < '" . (new DateTimeImmutable())->format('Y-m-d') . "'");
    $q->addWhere('contact_id IN (' . $q->prepare() . ')');

    $q->addWhere('contact_name = ' . $name); // line 36
    $q->addWhere("contact_name = '$name'"); // line 37
    $q->addWhere('contact_name IN (' . implode(',', $names) . ')'); // line 38
    $q->addOrder('contact_name ' . $untyped); // line 39
    $q->addHaving('total > ' . $name); // line 40
    $q->addJoin('users', 'u', 'u.user_id = ' . $name); // line 41
    $q->leftJoin('users', 'u', 'u.user_contact = c.contact_id AND u.user_username = ' . $name); // line 42
    $q->addWhere('a = 1 AND '
        . 'b = ' . $untyped); // line 44
    $q->addJoin('users' . $name, 'u', 'u.user_id = c.contact_owner');
}

function query_concatenation_unknown_class($q, string $name): void
{
    $q->addWhere('contact_name = ' . $name); // line 50
}

final class NotAQuery
{
    public function addWhere(string $sql): void
    {
    }
}

function query_concatenation_other_class(NotAQuery $other, string $name): void
{
    $other->addWhere('contact_name = ' . $name);
}

/**
 * Variables last set from a quoting call (SafelyAssignedVariables).
 *
 * @param string $name
 * @param array<int, string> $rows
 */
function query_concatenation_variables(w2p_Database_Query $q, $name, array $rows, $untyped): void
{
    $quoted = $q->quote($name);
    $q->addWhere('contact_name = ' . $quoted);
    $like = $q->quote($name . '/%');
    $q->addWhere("contact_path LIKE $like AND contact_id > 1");
    $date = $name;
    $date = w2PsqlDateTime($q, $date);
    $q->addWhere('contact_updated > ' . $date);
    $list = '(' . (int) $name . ', ' . $q->quote($name) . ')';
    $list .= ' AND 1';
    $q->addWhere('contact_id IN ' . $list);
    foreach ($rows as $row) {
        $each = $q->quote($row);
        $q->addWhere('contact_name = ' . $each);
    }

    $q->addWhere('contact_name = ' . $name); // line 88: a parameter
    $reset = $q->quote($name);
    $reset = $untyped;
    $q->addWhere('contact_name = ' . $reset); // line 91: set again
    if ($untyped) {
        $branch = $q->quote($name);
    } else {
        $branch = $name;
    }
    $q->addWhere('contact_name = ' . $branch); // line 97: one branch isn't quoted
    if ($untyped) {
        $onlyIf = $q->quote($name);
    }
    $q->addWhere('contact_name = ' . $onlyIf); // line 101: may not be set
    $looped = $q->quote($name);
    foreach ($rows as $row) {
        $q->addWhere('contact_name = ' . $looped); // line 104: the loop sets it again
        $looped = $row;
    }
    $q->addWhere('contact_name = ' . $looped); // line 107
    $byRef = $q->quote($name);
    preg_match('/x/', $name, $byRef);
    $q->addWhere('contact_name = ' . $byRef); // line 110: passed to a call
    $appended = $q->quote($name);
    $appended .= $untyped;
    $q->addWhere('contact_name = ' . $appended); // line 113
}
