# Rendering

Written by `make bench`. The time is the median of 30 runs on the machine that ran it, with the views already compiled and the opcode cache of PHP on, as in production. The size is the HTML, before compression.

| What is drawn | Time | Budget | Size | Budget |
|---|---|---|---|---|
| Table, 50 rows and 5 columns | 0.719 ms | 2.0 ms | 37,207 B | 50,000 B |
| Table, 100 rows and 5 columns | 1.296 ms | 4.0 ms | 71,710 B | 95,000 B |
| Table, 25 rows and 3 columns, with its numbered pages | 0.402 ms | 2.0 ms | 16,559 B | 22,000 B |
| One text field | 0.055 ms | 0.2 ms | 867 B | 1,000 B |
| Form of 40 text fields | 1.806 ms | 5.0 ms | 34,804 B | 40,000 B |
| Form of 10 selects | 0.649 ms | 2.0 ms | 17,575 B | 20,000 B |
| Request to a page, its shell and its menu, no block | 1.193 ms | 5.0 ms | 20,198 B | 27,000 B |
| Request to a page with one table block, 25 rows and 3 columns | 2.396 ms | 9.0 ms | 37,659 B | 43,000 B |
| Update of that table block, one request | 1.614 ms | 6.0 ms | 18,283 B | 20,000 B |
| A page change of that table block, one request | 1.664 ms | 6.0 ms | 18,398 B | 20,000 B |
| A sort of that table block, one request | 1.682 ms | 6.0 ms | 18,417 B | 20,000 B |
| Request to that page when its table declares two filters | 2.728 ms | 9.0 ms | 42,963 B | 46,000 B |
| Request to that page when its table has a select with options from a source | 3.102 ms | 9.0 ms | 45,023 B | 48,000 B |
| The filters of that table cleared, one request | 1.905 ms | 6.0 ms | 24,127 B | 25,500 B |
| Request to a page with one display of six values | 1.910 ms | 9.0 ms | 22,917 B | 26,000 B |
| Request to a page of a section with two columns, a display in each | 2.288 ms | 9.0 ms | 24,959 B | 27,500 B |
| Request to a page of three blocks that load apart, drawn without them | 2.607 ms | 9.0 ms | 46,041 B | 50,000 B |
| Request to a page of two tables whose page sizes the person chooses | 3.538 ms | 9.0 ms | 46,232 B | 49,500 B |
| Request to the dashboard of the panel over GitHub | 4.867 ms | 9.0 ms | 56,392 B | 60,000 B |
| That page, the debug plugin named, outside debug mode | 2.518 ms | 9.0 ms | 37,840 B | 43,000 B |
| That update, the debug plugin named, outside debug mode | 1.708 ms | 6.0 ms | 18,312 B | 20,000 B |
| That page, in debug mode, no plugin | 3.157 ms | 9.0 ms | 37,659 B | 43,000 B |
| That page, in debug mode, the debug plugin named | 3.119 ms | 11.0 ms | 55,338 B | 60,000 B |
| That update, in debug mode, no plugin | 1.660 ms | 6.0 ms | 18,283 B | 20,000 B |
| That page, with the support code of the demo | 2.529 ms | 9.0 ms | 38,480 B | 43,000 B |
| That update, in debug mode, the debug plugin named | 1.733 ms | 7.0 ms | 25,914 B | 28,500 B |

What is added to the same thing without it: the debug plugin, and a page change next to a block that is only drawn again. Past its budget, the build fails.

| What is added | Time | Budget |
|---|---|---|
| The debug plugin on a page, in debug mode | -0.038 ms | 2.0 ms |
| The debug plugin on an update, in debug mode | +0.073 ms | 1.0 ms |
| The debug plugin named on a page, outside debug mode | +0.122 ms | 0.5 ms |
| The support code of the demo on a page | +0.133 ms | 0.5 ms |
| A page change, next to the same block only drawn again | +0.050 ms | 0.5 ms |
| The debug plugin named on an update, outside debug mode | +0.094 ms | 0.5 ms |
