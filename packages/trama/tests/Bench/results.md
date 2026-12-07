# Rendering

Written by `make bench`. The time is the median of 30 runs on the machine that ran it, with the views already compiled and the opcode cache of PHP on, as in production. The size is the HTML, before compression.

| What is drawn | Time | Budget | Size | Budget |
|---|---|---|---|---|
| Table, 50 rows and 5 columns | 0.408 ms | 2.0 ms | 37,191 B | 50,000 B |
| Table, 100 rows and 5 columns | 0.745 ms | 4.0 ms | 71,694 B | 95,000 B |
| Table, 25 rows and 3 columns, with its numbered pages | 0.294 ms | 2.0 ms | 16,539 B | 22,000 B |
| One text field | 0.033 ms | 0.2 ms | 809 B | 1,000 B |
| Form of 40 text fields | 1.100 ms | 5.0 ms | 32,484 B | 40,000 B |
| Form of 10 selects | 0.423 ms | 2.0 ms | 15,625 B | 20,000 B |
| Request to a page, its shell and its menu, no block | 1.147 ms | 5.0 ms | 20,178 B | 27,000 B |
| Request to a page with one table block, 25 rows and 3 columns | 2.094 ms | 9.0 ms | 37,221 B | 43,000 B |
| Update of that table block, one request | 1.418 ms | 6.0 ms | 17,944 B | 20,000 B |
| A page change of that table block, one request | 1.478 ms | 6.0 ms | 18,059 B | 20,000 B |
| A sort of that table block, one request | 1.445 ms | 6.0 ms | 18,078 B | 20,000 B |
| That page, the debug plugin named, outside debug mode | 2.217 ms | 9.0 ms | 37,402 B | 43,000 B |
| That update, the debug plugin named, outside debug mode | 1.484 ms | 6.0 ms | 17,973 B | 20,000 B |
| That page, in debug mode, no plugin | 2.376 ms | 9.0 ms | 37,221 B | 43,000 B |
| That page, in debug mode, the debug plugin named | 2.680 ms | 11.0 ms | 54,900 B | 60,000 B |
| That update, in debug mode, no plugin | 1.382 ms | 6.0 ms | 17,944 B | 20,000 B |
| That page, with the support code of the demo | 2.117 ms | 9.0 ms | 38,042 B | 43,000 B |
| That update, in debug mode, the debug plugin named | 1.508 ms | 7.0 ms | 25,679 B | 28,500 B |

What is added to the same thing without it: the debug plugin, and a page change next to a block that is only drawn again. Past its budget, the build fails.

| What is added | Time | Budget |
|---|---|---|
| The debug plugin on a page, in debug mode | +0.304 ms | 2.0 ms |
| The debug plugin on an update, in debug mode | +0.126 ms | 1.0 ms |
| The debug plugin named on a page, outside debug mode | +0.123 ms | 0.5 ms |
| The support code of the demo on a page | +0.023 ms | 0.5 ms |
| A page change, next to the same block only drawn again | +0.060 ms | 0.5 ms |
| The debug plugin named on an update, outside debug mode | +0.066 ms | 0.5 ms |
