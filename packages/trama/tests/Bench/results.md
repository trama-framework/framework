# Rendering

Written by `make bench`. The time is the median of 30 runs on the machine that ran it, with the views already compiled and the opcode cache of PHP on, as in production. The size is the HTML, before compression.

| What is drawn | Time | Budget | Size | Budget |
|---|---|---|---|---|
| Table, 50 rows and 5 columns | 0.701 ms | 2.0 ms | 37,207 B | 50,000 B |
| Table, 100 rows and 5 columns | 1.287 ms | 4.0 ms | 71,710 B | 95,000 B |
| Table, 25 rows and 3 columns, with its numbered pages | 0.407 ms | 2.0 ms | 16,559 B | 22,000 B |
| One text field | 0.061 ms | 0.2 ms | 830 B | 1,000 B |
| Form of 40 text fields | 2.029 ms | 5.0 ms | 33,324 B | 40,000 B |
| Form of 10 selects | 0.837 ms | 2.0 ms | 17,205 B | 20,000 B |
| Request to a page, its shell and its menu, no block | 1.180 ms | 5.0 ms | 20,198 B | 27,000 B |
| Request to a page with one table block, 25 rows and 3 columns | 2.374 ms | 9.0 ms | 37,480 B | 43,000 B |
| Update of that table block, one request | 1.649 ms | 6.0 ms | 18,144 B | 20,000 B |
| A page change of that table block, one request | 1.641 ms | 6.0 ms | 18,259 B | 20,000 B |
| A sort of that table block, one request | 1.629 ms | 6.0 ms | 18,278 B | 20,000 B |
| Request to that page when its table declares two filters | 2.631 ms | 9.0 ms | 42,704 B | 46,000 B |
| Request to that page when its table has a select with options from a source | 2.883 ms | 9.0 ms | 44,803 B | 48,000 B |
| The filters of that table cleared, one request | 1.839 ms | 6.0 ms | 23,906 B | 25,500 B |
| Request to a page with one display of six values | 1.824 ms | 9.0 ms | 24,189 B | 26,000 B |
| Request to a page of a section with two columns, a display in each | 2.196 ms | 9.0 ms | 24,777 B | 27,500 B |
| Request to a page of three blocks that load apart, drawn without them | 2.427 ms | 9.0 ms | 45,441 B | 50,000 B |
| Request to a page of two tables whose page sizes the person chooses | 3.287 ms | 9.0 ms | 45,829 B | 49,500 B |
| Request to the dashboard of the panel over GitHub | 4.900 ms | 9.0 ms | 54,318 B | 60,000 B |
| That page, the debug plugin named, outside debug mode | 2.379 ms | 9.0 ms | 37,661 B | 43,000 B |
| That update, the debug plugin named, outside debug mode | 1.673 ms | 6.0 ms | 18,173 B | 20,000 B |
| That page, in debug mode, no plugin | 2.613 ms | 9.0 ms | 37,480 B | 43,000 B |
| That page, in debug mode, the debug plugin named | 2.919 ms | 11.0 ms | 55,159 B | 60,000 B |
| That update, in debug mode, no plugin | 1.610 ms | 6.0 ms | 18,144 B | 20,000 B |
| That page, with the support code of the demo | 2.506 ms | 9.0 ms | 38,301 B | 43,000 B |
| That update, in debug mode, the debug plugin named | 1.766 ms | 7.0 ms | 25,775 B | 28,500 B |

What is added to the same thing without it: the debug plugin, and a page change next to a block that is only drawn again. Past its budget, the build fails.

| What is added | Time | Budget |
|---|---|---|
| The debug plugin on a page, in debug mode | +0.306 ms | 2.0 ms |
| The debug plugin on an update, in debug mode | +0.156 ms | 1.0 ms |
| The debug plugin named on a page, outside debug mode | +0.005 ms | 0.5 ms |
| The support code of the demo on a page | +0.132 ms | 0.5 ms |
| A page change, next to the same block only drawn again | -0.008 ms | 0.5 ms |
| The debug plugin named on an update, outside debug mode | +0.024 ms | 0.5 ms |
