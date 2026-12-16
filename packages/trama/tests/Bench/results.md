# Rendering

Written by `make bench`. The time is the median of 30 runs on the machine that ran it, with the views already compiled and the opcode cache of PHP on, as in production. The size is the HTML, before compression.

| What is drawn | Time | Budget | Size | Budget |
|---|---|---|---|---|
| Table, 50 rows and 5 columns | 1.406 ms | 2.0 ms | 37,207 B | 50,000 B |
| Table, 50 rows and 5 columns, each row a link to a page | 1.500 ms | 2.5 ms | 62,542 B | 66,000 B |
| Table, 100 rows and 5 columns | 2.716 ms | 4.0 ms | 71,710 B | 95,000 B |
| Table, 25 rows and 3 columns, with its numbered pages | 0.626 ms | 2.0 ms | 16,559 B | 22,000 B |
| One text field | 0.061 ms | 0.2 ms | 830 B | 1,000 B |
| Form of 40 text fields | 2.086 ms | 5.0 ms | 33,324 B | 40,000 B |
| Form of 10 selects | 0.835 ms | 2.0 ms | 17,205 B | 20,000 B |
| Request to a page, its shell and its menu, no block | 1.202 ms | 5.0 ms | 20,198 B | 27,000 B |
| Request to a page with one table block, 25 rows and 3 columns | 2.624 ms | 9.0 ms | 37,480 B | 43,000 B |
| Update of that table block, one request | 1.867 ms | 6.0 ms | 18,144 B | 20,000 B |
| A page change of that table block, one request | 1.837 ms | 6.0 ms | 18,259 B | 20,000 B |
| A sort of that table block, one request | 1.874 ms | 6.0 ms | 18,278 B | 20,000 B |
| Request to that page when its table declares two filters | 2.849 ms | 9.0 ms | 42,704 B | 46,000 B |
| Request to that page when its table has a select with options from a source | 3.253 ms | 9.0 ms | 44,803 B | 48,000 B |
| The filters of that table cleared, one request | 2.132 ms | 6.0 ms | 23,906 B | 25,500 B |
| Request to a page with one display of six values | 1.855 ms | 9.0 ms | 24,189 B | 26,000 B |
| Request to a page of a section with two columns, a display in each | 2.316 ms | 9.0 ms | 24,777 B | 27,500 B |
| Request to a page of three blocks that load apart, drawn without them | 2.556 ms | 9.0 ms | 45,441 B | 50,000 B |
| Request to a page of two tables whose page sizes the person chooses | 3.508 ms | 9.0 ms | 45,829 B | 49,500 B |
| Request to the dashboard of the panel over GitHub | 5.212 ms | 9.0 ms | 54,391 B | 60,000 B |
| That page, the debug plugin named, outside debug mode | 2.794 ms | 9.0 ms | 37,661 B | 43,000 B |
| That update, the debug plugin named, outside debug mode | 1.892 ms | 6.0 ms | 18,173 B | 20,000 B |
| That page, in debug mode, no plugin | 2.900 ms | 9.0 ms | 37,480 B | 43,000 B |
| That page, in debug mode, the debug plugin named | 3.227 ms | 11.0 ms | 55,159 B | 60,000 B |
| That update, in debug mode, no plugin | 1.910 ms | 6.0 ms | 18,144 B | 20,000 B |
| That page, with the support code of the demo | 2.719 ms | 9.0 ms | 38,301 B | 43,000 B |
| That update, in debug mode, the debug plugin named | 1.997 ms | 7.0 ms | 25,775 B | 28,500 B |

What is added to the same thing without it: the debug plugin, the links of the rows of a table, and a page change next to a block that is only drawn again. Past its budget, the build fails.

| What is added | Time | Budget |
|---|---|---|
| The debug plugin on a page, in debug mode | +0.327 ms | 2.0 ms |
| The debug plugin on an update, in debug mode | +0.087 ms | 1.0 ms |
| The debug plugin named on a page, outside debug mode | +0.170 ms | 0.5 ms |
| The support code of the demo on a page | +0.095 ms | 0.5 ms |
| The links of 50 rows of 5 columns, next to the same table without them | +0.094 ms | 0.5 ms |
| A page change, next to the same block only drawn again | -0.030 ms | 0.5 ms |
| The debug plugin named on an update, outside debug mode | +0.025 ms | 0.5 ms |
