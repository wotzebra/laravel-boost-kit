# Fuzz vectors

A fuzz vector is a value that is known to break code that does not expect it. Send them one field at a time, and in pairs for fields that depend on each other (a start and an end date, a quantity and a price).

The expected answer is always a validation error or a correct result. A server error, a stack trace, a changed record that should not change or a response that takes far longer than usual is a bug.

## Numbers

| Vector | Breaks |
|---|---|
| `0`, `-1` | Divisions, quantities, pagination |
| `2147483647`, `2147483648`, `9223372036854775808` | `int` columns, casts, ids |
| `1.5`, `1e309`, `"NaN"`, `"Infinity"` | Integer fields, rounding, JSON encoding |
| `"1"`, `" 1"`, `"1abc"`, `"0x10"` | Loose comparisons and casts |
| `true`, `null`, `[]`, `{}` | Code that expects a number |

## Strings

| Vector | Breaks |
|---|---|
| `""`, `" "` | Required fields that only check presence |
| 256, 65 536 and 1 000 000 characters | `varchar` and `text` columns, memory |
| `'`, `"`, `\`, `%`, `_`, `` ` `` | Raw queries, `LIKE` searches, shell commands |
| `<script>alert(1)</script>`, `{{ 7*7 }}`, `${7*7}` | Output that is not escaped, templates |
| `../../.env`, `/etc/passwd`, `file.php%00.jpg` | Paths built from input |
| `\u0000`, `\r\n`, emoji, right-to-left text, combining characters | Encoding, headers, string length |
| `"null"`, `"undefined"`, `"true"` | Code that compares strings with types |

## Arrays and objects

| Vector | Breaks |
|---|---|
| `[]`, `{}` where a scalar is expected | Code that expects a string or a number |
| A string where an array is expected | `foreach` and `count` |
| 10 000 items | Loops with a query per item, memory |
| Duplicate items | Unique constraints, sync of relations |
| Nested 100 levels deep | Recursion, JSON parsing |
| Unknown keys | Mass assignment, code that passes the whole array on |

## Dates

| Vector | Breaks |
|---|---|
| `0000-00-00`, `1970-01-01`, `2038-01-19T03:14:08Z`, `9999-12-31` | `timestamp` columns, Carbon |
| `2026-02-30`, `2026-13-01` | Parsing without strict format |
| An end date before the start date | Ranges and durations |
| A time in a daylight saving gap | Time zones |

## Files

| Vector | Breaks |
|---|---|
| An empty file | Parsers that expect content |
| A file with a valid extension and other content | Checks on the extension instead of the MIME type |
| A file of the maximum size plus one byte | Upload limits of PHP, the web server and the validation |
| A CSV or Excel file with formulas (`=HYPERLINK("https://example.com", "x")`, `@SUM(1+1)`), an extra column, a missing column, another encoding | Imports and exports |
| An image of 1 by 1 and of 20 000 by 20 000 pixels | Image processing, memory |
