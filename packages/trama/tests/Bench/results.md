# Rendering

Written by `make bench`. The time is the median of 30 runs on the machine that ran it, with the views already compiled and the opcode cache of PHP on, as in production. The size is the HTML, before compression.

| What is drawn | Time | Budget | Size | Budget |
|---|---|---|---|---|
| Table, 50 rows and 5 columns | 0.543 ms | 2.0 ms | 37,204 B | 50,000 B |
| Table, 100 rows and 5 columns | 1.031 ms | 4.0 ms | 71,707 B | 95,000 B |
| Table, 25 rows and 3 columns, with its numbered pages | 0.345 ms | 2.0 ms | 16,552 B | 22,000 B |
| One text field | 0.050 ms | 0.2 ms | 855 B | 1,000 B |
| Form of 40 text fields | 1.509 ms | 5.0 ms | 34,324 B | 40,000 B |
| Form of 10 selects | 0.588 ms | 2.0 ms | 17,575 B | 20,000 B |
| Request to a page, its shell and its menu, no block | 1.186 ms | 5.0 ms | 20,178 B | 27,000 B |
| Request to a page with one table block, 25 rows and 3 columns | 2.251 ms | 9.0 ms | 37,330 B | 43,000 B |
| Update of that table block, one request | 1.512 ms | 6.0 ms | 18,062 B | 20,000 B |
| A page change of that table block, one request | 1.531 ms | 6.0 ms | 18,177 B | 20,000 B |
| A sort of that table block, one request | 1.611 ms | 6.0 ms | 18,196 B | 20,000 B |
| Request to that page when its table declares two filters | 2.452 ms | 9.0 ms | 42,703 B | 46,000 B |
| Request to that page when its table has a select with options from a source | 2.936 ms | 9.0 ms | 44,766 B | 48,000 B |
| The filters of that table cleared, one request | 1.716 ms | 6.0 ms | 23,974 B | 25,500 B |
| Request to a page with one display of six values | 1.672 ms | 9.0 ms | 23,390 B | 26,000 B |
| Request to a page of a section with two columns, a display in each | 2.147 ms | 9.0 ms | 24,826 B | 27,500 B |
| Request to a page of three blocks that load apart, drawn without them | 2.247 ms | 9.0 ms | 45,465 B | 50,000 B |
| Request to a page of two tables whose page sizes the person chooses | 3.206 ms | 9.0 ms | 45,650 B | 49,500 B |
| Request to the dashboard of the panel over GitHub | 3.042 ms | 9.0 ms | 53,200 B | 54,500 B |
| That page, the debug plugin named, outside debug mode | 2.401 ms | 9.0 ms | 37,511 B | 43,000 B |
| That update, the debug plugin named, outside debug mode | 1.608 ms | 6.0 ms | 18,091 B | 20,000 B |
| That page, in debug mode, no plugin | 2.575 ms | 9.0 ms | 37,330 B | 43,000 B |
| That page, in debug mode, the debug plugin named | 2.845 ms | 11.0 ms | 55,009 B | 60,000 B |
| That update, in debug mode, no plugin | 1.533 ms | 6.0 ms | 18,062 B | 20,000 B |
| That page, with the support code of the demo | 2.306 ms | 9.0 ms | 38,151 B | 43,000 B |
| That update, in debug mode, the debug plugin named | 1.702 ms | 7.0 ms | 25,693 B | 28,500 B |

What is added to the same thing without it: the debug plugin, and a page change next to a block that is only drawn again. Past its budget, the build fails.

| What is added | Time | Budget |
|---|---|---|
| The debug plugin on a page, in debug mode | +0.270 ms | 2.0 ms |
| The debug plugin on an update, in debug mode | +0.169 ms | 1.0 ms |
| The debug plugin named on a page, outside debug mode | +0.150 ms | 0.5 ms |
| The support code of the demo on a page | +0.055 ms | 0.5 ms |
| A page change, next to the same block only drawn again | +0.019 ms | 0.5 ms |
| The debug plugin named on an update, outside debug mode | +0.096 ms | 0.5 ms |
