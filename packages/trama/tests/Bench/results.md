# Rendering

Written by `make bench`. The time is the median of 30 runs on the machine that ran it, with the views already compiled and the opcode cache of PHP on, as in production. The size is the HTML, before compression.

| What is drawn | Time | Budget | Size | Budget |
|---|---|---|---|---|
| Table, 50 rows and 5 columns | 1.372 ms | 2.0 ms | 37,218 B | 50,000 B |
| Table, 50 rows and 5 columns, each row a link to a page | 1.439 ms | 2.5 ms | 62,553 B | 66,000 B |
| Table, 100 rows and 5 columns | 2.619 ms | 4.0 ms | 71,721 B | 95,000 B |
| Table, 25 rows and 3 columns, with its numbered pages | 0.614 ms | 2.0 ms | 16,570 B | 22,000 B |
| One text field | 0.060 ms | 0.2 ms | 830 B | 1,000 B |
| Form of 40 text fields | 1.982 ms | 5.0 ms | 33,324 B | 40,000 B |
| Form of 10 selects | 0.820 ms | 2.0 ms | 17,205 B | 20,000 B |
| Request to a page, its shell and its menu, no block | 1.201 ms | 5.0 ms | 21,245 B | 27,000 B |
| Request to a page with one table block, 25 rows and 3 columns | 3.016 ms | 9.0 ms | 39,825 B | 43,000 B |
| Update of that table block, one request | 2.046 ms | 6.0 ms | 18,239 B | 20,000 B |
| A page change of that table block, one request | 2.016 ms | 6.0 ms | 18,354 B | 20,000 B |
| A sort of that table block, one request | 1.975 ms | 6.0 ms | 18,373 B | 20,000 B |
| Request to that page when its table declares two filters | 3.298 ms | 9.0 ms | 45,047 B | 46,000 B |
| Request to that page when its table has a select with options from a source | 3.718 ms | 9.0 ms | 47,142 B | 48,000 B |
| The filters of that table cleared, one request | 2.302 ms | 6.0 ms | 24,001 B | 25,500 B |
| Request to a page with one display of six values | 1.916 ms | 9.0 ms | 25,364 B | 26,000 B |
| Request to a page of a section with two columns, a display in each | 2.307 ms | 9.0 ms | 26,080 B | 27,500 B |
| Request to a page of three blocks that load apart, drawn without them | 2.811 ms | 9.0 ms | 47,880 B | 50,000 B |
| Request to a page of two tables whose page sizes the person chooses | 4.094 ms | 9.0 ms | 48,389 B | 49,500 B |
| Request to the dashboard of the panel over GitHub | 5.496 ms | 9.0 ms | 57,290 B | 60,000 B |
| That page, the debug plugin named, outside debug mode | 3.146 ms | 9.0 ms | 40,028 B | 43,000 B |
| That update, the debug plugin named, outside debug mode | 2.057 ms | 6.0 ms | 18,268 B | 20,000 B |
| That page, in debug mode, no plugin | 3.441 ms | 9.0 ms | 39,825 B | 43,000 B |
| That page, in debug mode, the debug plugin named | 3.651 ms | 11.0 ms | 57,523 B | 60,000 B |
| That update, in debug mode, no plugin | 1.989 ms | 6.0 ms | 18,239 B | 20,000 B |
| That page, with the support code of the demo | 2.999 ms | 9.0 ms | 40,677 B | 43,000 B |
| That update, in debug mode, the debug plugin named | 2.091 ms | 7.0 ms | 25,870 B | 28,500 B |

What is added to the same thing without it: the debug plugin, the links of the rows of a table, and a page change next to a block that is only drawn again. Past its budget, the build fails.

| What is added | Time | Budget |
|---|---|---|
| The debug plugin on a page, in debug mode | +0.210 ms | 2.0 ms |
| The debug plugin on an update, in debug mode | +0.102 ms | 1.0 ms |
| The debug plugin named on a page, outside debug mode | +0.130 ms | 0.5 ms |
| The support code of the demo on a page | -0.017 ms | 0.5 ms |
| The links of 50 rows of 5 columns, next to the same table without them | +0.067 ms | 0.5 ms |
| A page change, next to the same block only drawn again | -0.030 ms | 0.5 ms |
| The debug plugin named on an update, outside debug mode | +0.011 ms | 0.5 ms |
