# Rendering

Written by `make bench`. The time is the median of 30 runs on the machine that ran it, with the views already compiled and the opcode cache of PHP on, as in production. The size is the HTML, before compression.

| What is drawn | Time | Budget | Size | Budget |
|---|---|---|---|---|
| Table, 50 rows and 5 columns | 0.409 ms | 2.0 ms | 37,204 B | 50,000 B |
| Table, 100 rows and 5 columns | 0.760 ms | 4.0 ms | 71,707 B | 95,000 B |
| Table, 25 rows and 3 columns, with its numbered pages | 0.300 ms | 2.0 ms | 16,552 B | 22,000 B |
| One text field | 0.033 ms | 0.2 ms | 809 B | 1,000 B |
| Form of 40 text fields | 1.062 ms | 5.0 ms | 32,484 B | 40,000 B |
| Form of 10 selects | 0.407 ms | 2.0 ms | 15,625 B | 20,000 B |
| Request to a page, its shell and its menu, no block | 1.125 ms | 5.0 ms | 20,178 B | 27,000 B |
| Request to a page with one table block, 25 rows and 3 columns | 2.077 ms | 9.0 ms | 37,348 B | 43,000 B |
| Update of that table block, one request | 1.388 ms | 6.0 ms | 18,048 B | 20,000 B |
| A page change of that table block, one request | 1.495 ms | 6.0 ms | 18,163 B | 20,000 B |
| A sort of that table block, one request | 1.459 ms | 6.0 ms | 18,182 B | 20,000 B |
| Request to that page when its table declares two filters | 2.360 ms | 9.0 ms | 41,645 B | 46,000 B |
| The filters of that table cleared, one request | 1.639 ms | 6.0 ms | 22,859 B | 25,500 B |
| That page, the debug plugin named, outside debug mode | 2.241 ms | 9.0 ms | 37,529 B | 43,000 B |
| That update, the debug plugin named, outside debug mode | 1.483 ms | 6.0 ms | 18,077 B | 20,000 B |
| That page, in debug mode, no plugin | 2.350 ms | 9.0 ms | 37,348 B | 43,000 B |
| That page, in debug mode, the debug plugin named | 2.615 ms | 11.0 ms | 55,027 B | 60,000 B |
| That update, in debug mode, no plugin | 1.394 ms | 6.0 ms | 18,048 B | 20,000 B |
| That page, with the support code of the demo | 2.139 ms | 9.0 ms | 38,169 B | 43,000 B |
| That update, in debug mode, the debug plugin named | 1.509 ms | 7.0 ms | 25,783 B | 28,500 B |

What is added to the same thing without it: the debug plugin, and a page change next to a block that is only drawn again. Past its budget, the build fails.

| What is added | Time | Budget |
|---|---|---|
| The debug plugin on a page, in debug mode | +0.265 ms | 2.0 ms |
| The debug plugin on an update, in debug mode | +0.115 ms | 1.0 ms |
| The debug plugin named on a page, outside debug mode | +0.164 ms | 0.5 ms |
| The support code of the demo on a page | +0.062 ms | 0.5 ms |
| A page change, next to the same block only drawn again | +0.107 ms | 0.5 ms |
| The debug plugin named on an update, outside debug mode | +0.095 ms | 0.5 ms |
