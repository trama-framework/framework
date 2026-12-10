# Rendering

Written by `make bench`. The time is the median of 30 runs on the machine that ran it, with the views already compiled and the opcode cache of PHP on, as in production. The size is the HTML, before compression.

| What is drawn | Time | Budget | Size | Budget |
|---|---|---|---|---|
| Table, 50 rows and 5 columns | 0.581 ms | 2.0 ms | 36,954 B | 50,000 B |
| Table, 100 rows and 5 columns | 1.099 ms | 4.0 ms | 71,207 B | 95,000 B |
| Table, 25 rows and 3 columns, with its numbered pages | 0.356 ms | 2.0 ms | 16,477 B | 22,000 B |
| One text field | 0.048 ms | 0.2 ms | 855 B | 1,000 B |
| Form of 40 text fields | 1.445 ms | 5.0 ms | 34,324 B | 40,000 B |
| Form of 10 selects | 0.578 ms | 2.0 ms | 17,575 B | 20,000 B |
| Request to a page, its shell and its menu, no block | 1.239 ms | 5.0 ms | 20,178 B | 27,000 B |
| Request to a page with one table block, 25 rows and 3 columns | 2.246 ms | 9.0 ms | 37,301 B | 43,000 B |
| Update of that table block, one request | 1.530 ms | 6.0 ms | 17,942 B | 20,000 B |
| A page change of that table block, one request | 1.555 ms | 6.0 ms | 18,057 B | 20,000 B |
| A sort of that table block, one request | 1.554 ms | 6.0 ms | 18,076 B | 20,000 B |
| Request to that page when its table declares two filters | 2.683 ms | 9.0 ms | 42,674 B | 46,000 B |
| Request to that page when its table has a select with options from a source | 3.098 ms | 9.0 ms | 44,737 B | 48,000 B |
| The filters of that table cleared, one request | 1.893 ms | 6.0 ms | 23,854 B | 25,500 B |
| Request to a page with one display of six values | 1.677 ms | 9.0 ms | 23,217 B | 26,000 B |
| Request to a page of a section with two columns, a display in each | 2.180 ms | 9.0 ms | 24,823 B | 27,500 B |
| Request to a page of three blocks that load apart, drawn without them | 2.338 ms | 9.0 ms | 45,625 B | 50,000 B |
| Request to a page of two tables whose page sizes the person chooses | 3.274 ms | 9.0 ms | 45,692 B | 49,500 B |
| Request to the dashboard of the panel over GitHub | 3.177 ms | 9.0 ms | 54,811 B | 56,000 B |
| That page, the debug plugin named, outside debug mode | 2.324 ms | 9.0 ms | 37,482 B | 43,000 B |
| That update, the debug plugin named, outside debug mode | 1.528 ms | 6.0 ms | 17,971 B | 20,000 B |
| That page, in debug mode, no plugin | 2.452 ms | 9.0 ms | 37,301 B | 43,000 B |
| That page, in debug mode, the debug plugin named | 2.732 ms | 11.0 ms | 54,980 B | 60,000 B |
| That update, in debug mode, no plugin | 1.518 ms | 6.0 ms | 17,942 B | 20,000 B |
| That page, with the support code of the demo | 2.265 ms | 9.0 ms | 38,122 B | 43,000 B |
| That update, in debug mode, the debug plugin named | 1.625 ms | 7.0 ms | 25,573 B | 28,500 B |

What is added to the same thing without it: the debug plugin, and a page change next to a block that is only drawn again. Past its budget, the build fails.

| What is added | Time | Budget |
|---|---|---|
| The debug plugin on a page, in debug mode | +0.280 ms | 2.0 ms |
| The debug plugin on an update, in debug mode | +0.107 ms | 1.0 ms |
| The debug plugin named on a page, outside debug mode | +0.078 ms | 0.5 ms |
| The support code of the demo on a page | +0.019 ms | 0.5 ms |
| A page change, next to the same block only drawn again | +0.025 ms | 0.5 ms |
| The debug plugin named on an update, outside debug mode | -0.002 ms | 0.5 ms |
