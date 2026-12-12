# Rendering

Written by `make bench`. The time is the median of 30 runs on the machine that ran it, with the views already compiled and the opcode cache of PHP on, as in production. The size is the HTML, before compression.

| What is drawn | Time | Budget | Size | Budget |
|---|---|---|---|---|
| Table, 50 rows and 5 columns | 0.695 ms | 2.0 ms | 37,207 B | 50,000 B |
| Table, 100 rows and 5 columns | 1.289 ms | 4.0 ms | 71,710 B | 95,000 B |
| Table, 25 rows and 3 columns, with its numbered pages | 0.400 ms | 2.0 ms | 16,559 B | 22,000 B |
| One text field | 0.059 ms | 0.2 ms | 830 B | 1,000 B |
| Form of 40 text fields | 1.972 ms | 5.0 ms | 33,324 B | 40,000 B |
| Form of 10 selects | 0.815 ms | 2.0 ms | 17,205 B | 20,000 B |
| Request to a page, its shell and its menu, no block | 1.170 ms | 5.0 ms | 20,198 B | 27,000 B |
| Request to a page with one table block, 25 rows and 3 columns | 2.295 ms | 9.0 ms | 37,480 B | 43,000 B |
| Update of that table block, one request | 1.591 ms | 6.0 ms | 18,144 B | 20,000 B |
| A page change of that table block, one request | 1.741 ms | 6.0 ms | 18,259 B | 20,000 B |
| A sort of that table block, one request | 1.655 ms | 6.0 ms | 18,278 B | 20,000 B |
| Request to that page when its table declares two filters | 2.687 ms | 9.0 ms | 42,704 B | 46,000 B |
| Request to that page when its table has a select with options from a source | 3.097 ms | 9.0 ms | 44,803 B | 48,000 B |
| The filters of that table cleared, one request | 1.868 ms | 6.0 ms | 23,906 B | 25,500 B |
| Request to a page with one display of six values | 1.759 ms | 9.0 ms | 22,917 B | 26,000 B |
| Request to a page of a section with two columns, a display in each | 2.159 ms | 9.0 ms | 24,959 B | 27,500 B |
| Request to a page of three blocks that load apart, drawn without them | 2.537 ms | 9.0 ms | 45,562 B | 50,000 B |
| Request to a page of two tables whose page sizes the person chooses | 3.450 ms | 9.0 ms | 45,829 B | 49,500 B |
| Request to the dashboard of the panel over GitHub | 5.007 ms | 9.0 ms | 55,445 B | 60,000 B |
| That page, the debug plugin named, outside debug mode | 2.475 ms | 9.0 ms | 37,661 B | 43,000 B |
| That update, the debug plugin named, outside debug mode | 1.637 ms | 6.0 ms | 18,173 B | 20,000 B |
| That page, in debug mode, no plugin | 2.586 ms | 9.0 ms | 37,480 B | 43,000 B |
| That page, in debug mode, the debug plugin named | 2.911 ms | 11.0 ms | 55,159 B | 60,000 B |
| That update, in debug mode, no plugin | 1.592 ms | 6.0 ms | 18,144 B | 20,000 B |
| That page, with the support code of the demo | 2.406 ms | 9.0 ms | 38,301 B | 43,000 B |
| That update, in debug mode, the debug plugin named | 1.723 ms | 7.0 ms | 25,775 B | 28,500 B |

What is added to the same thing without it: the debug plugin, and a page change next to a block that is only drawn again. Past its budget, the build fails.

| What is added | Time | Budget |
|---|---|---|
| The debug plugin on a page, in debug mode | +0.325 ms | 2.0 ms |
| The debug plugin on an update, in debug mode | +0.131 ms | 1.0 ms |
| The debug plugin named on a page, outside debug mode | +0.180 ms | 0.5 ms |
| The support code of the demo on a page | +0.111 ms | 0.5 ms |
| A page change, next to the same block only drawn again | +0.150 ms | 0.5 ms |
| The debug plugin named on an update, outside debug mode | +0.046 ms | 0.5 ms |
