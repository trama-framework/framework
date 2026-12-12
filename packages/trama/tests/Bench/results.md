# Rendering

Written by `make bench`. The time is the median of 30 runs on the machine that ran it, with the views already compiled and the opcode cache of PHP on, as in production. The size is the HTML, before compression.

| What is drawn | Time | Budget | Size | Budget |
|---|---|---|---|---|
| Table, 50 rows and 5 columns | 0.656 ms | 2.0 ms | 36,966 B | 50,000 B |
| Table, 100 rows and 5 columns | 1.254 ms | 4.0 ms | 71,219 B | 95,000 B |
| Table, 25 rows and 3 columns, with its numbered pages | 0.382 ms | 2.0 ms | 16,489 B | 22,000 B |
| One text field | 0.051 ms | 0.2 ms | 867 B | 1,000 B |
| Form of 40 text fields | 1.538 ms | 5.0 ms | 34,804 B | 40,000 B |
| Form of 10 selects | 0.593 ms | 2.0 ms | 17,575 B | 20,000 B |
| Request to a page, its shell and its menu, no block | 1.201 ms | 5.0 ms | 20,198 B | 27,000 B |
| Request to a page with one table block, 25 rows and 3 columns | 2.357 ms | 9.0 ms | 37,591 B | 43,000 B |
| Update of that table block, one request | 1.588 ms | 6.0 ms | 18,140 B | 20,000 B |
| A page change of that table block, one request | 1.615 ms | 6.0 ms | 18,255 B | 20,000 B |
| A sort of that table block, one request | 1.613 ms | 6.0 ms | 18,274 B | 20,000 B |
| Request to that page when its table declares two filters | 2.488 ms | 9.0 ms | 42,976 B | 46,000 B |
| Request to that page when its table has a select with options from a source | 2.860 ms | 9.0 ms | 45,027 B | 48,000 B |
| The filters of that table cleared, one request | 1.805 ms | 6.0 ms | 24,064 B | 25,500 B |
| Request to a page with one display of six values | 2.174 ms | 9.0 ms | 23,413 B | 26,000 B |
| Request to a page of a section with two columns, a display in each | 2.945 ms | 9.0 ms | 25,467 B | 27,500 B |
| Request to a page of three blocks that load apart, drawn without them | 2.821 ms | 9.0 ms | 46,211 B | 50,000 B |
| Request to a page of two tables whose page sizes the person chooses | 3.376 ms | 9.0 ms | 46,264 B | 49,500 B |
| Request to the dashboard of the panel over GitHub | 5.552 ms | 9.0 ms | 56,582 B | 60,000 B |
| That page, the debug plugin named, outside debug mode | 2.364 ms | 9.0 ms | 37,772 B | 43,000 B |
| That update, the debug plugin named, outside debug mode | 1.655 ms | 6.0 ms | 18,169 B | 20,000 B |
| That page, in debug mode, no plugin | 2.629 ms | 9.0 ms | 37,591 B | 43,000 B |
| That page, in debug mode, the debug plugin named | 2.923 ms | 11.0 ms | 55,270 B | 60,000 B |
| That update, in debug mode, no plugin | 1.652 ms | 6.0 ms | 18,140 B | 20,000 B |
| That page, with the support code of the demo | 2.365 ms | 9.0 ms | 38,412 B | 43,000 B |
| That update, in debug mode, the debug plugin named | 1.709 ms | 7.0 ms | 25,771 B | 28,500 B |

What is added to the same thing without it: the debug plugin, and a page change next to a block that is only drawn again. Past its budget, the build fails.

| What is added | Time | Budget |
|---|---|---|
| The debug plugin on a page, in debug mode | +0.294 ms | 2.0 ms |
| The debug plugin on an update, in debug mode | +0.057 ms | 1.0 ms |
| The debug plugin named on a page, outside debug mode | +0.007 ms | 0.5 ms |
| The support code of the demo on a page | +0.008 ms | 0.5 ms |
| A page change, next to the same block only drawn again | +0.027 ms | 0.5 ms |
| The debug plugin named on an update, outside debug mode | +0.067 ms | 0.5 ms |
