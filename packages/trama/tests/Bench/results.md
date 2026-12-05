# Rendering

Written by `make bench`. The time is the median of 30 runs on the machine that ran it, with the views already compiled and the opcode cache of PHP on, as in production. The size is the HTML, before compression.

| What is drawn | Time | Budget | Size | Budget |
|---|---|---|---|---|
| Table, 50 rows and 5 columns | 0.398 ms | 2.0 ms | 37,191 B | 50,000 B |
| Table, 100 rows and 5 columns | 0.739 ms | 4.0 ms | 71,694 B | 95,000 B |
| Table, 25 rows and 3 columns, with its numbered pages | 0.291 ms | 2.0 ms | 16,539 B | 22,000 B |
| One text field | 0.033 ms | 0.2 ms | 809 B | 1,000 B |
| Form of 40 text fields | 1.082 ms | 5.0 ms | 32,484 B | 40,000 B |
| Form of 10 selects | 0.412 ms | 2.0 ms | 15,625 B | 20,000 B |
| Request to a page, its shell and its menu, no block | 1.094 ms | 5.0 ms | 20,173 B | 27,000 B |
| Request to a page with one table block, 25 rows and 3 columns | 2.014 ms | 9.0 ms | 37,216 B | 43,000 B |
| Update of that table block, one request | 1.373 ms | 6.0 ms | 17,944 B | 20,000 B |
| A page change of that table block, one request | 1.396 ms | 6.0 ms | 18,059 B | 20,000 B |
| A sort of that table block, one request | 1.388 ms | 6.0 ms | 18,078 B | 20,000 B |
| That page, the debug plugin named, outside debug mode | 2.004 ms | 9.0 ms | 37,397 B | 43,000 B |
| That update, the debug plugin named, outside debug mode | 1.359 ms | 6.0 ms | 17,973 B | 20,000 B |
| That page, in debug mode, no plugin | 2.223 ms | 9.0 ms | 37,216 B | 43,000 B |
| That page, in debug mode, the debug plugin named | 2.400 ms | 11.0 ms | 45,947 B | 50,000 B |
| That update, in debug mode, no plugin | 1.354 ms | 6.0 ms | 17,944 B | 20,000 B |
| That page, with the support code of the demo | 2.111 ms | 9.0 ms | 37,620 B | 43,000 B |
| That update, in debug mode, the debug plugin named | 1.492 ms | 7.0 ms | 23,968 B | 25,000 B |

What is added to the same thing without it: the debug plugin, and a page change next to a block that is only drawn again. Past its budget, the build fails.

| What is added | Time | Budget |
|---|---|---|
| The debug plugin on a page, in debug mode | +0.177 ms | 2.0 ms |
| The debug plugin on an update, in debug mode | +0.138 ms | 1.0 ms |
| The debug plugin named on a page, outside debug mode | -0.010 ms | 0.5 ms |
| The support code of the demo on a page | +0.097 ms | 0.5 ms |
| A page change, next to the same block only drawn again | +0.023 ms | 0.5 ms |
| The debug plugin named on an update, outside debug mode | -0.014 ms | 0.5 ms |
