# Rendering

Written by `make bench`. The time is the median of 30 runs on the machine that ran it, with the views already compiled and the opcode cache of PHP on, as in production. The size is the HTML, before compression.

| What is drawn | Time | Budget | Size | Budget |
|---|---|---|---|---|
| Table, 50 rows and 5 columns | 0.643 ms | 2.0 ms | 37,216 B | 50,000 B |
| Table, 100 rows and 5 columns | 1.205 ms | 4.0 ms | 71,719 B | 95,000 B |
| Table, 25 rows and 3 columns, with its numbered pages | 0.384 ms | 2.0 ms | 16,564 B | 22,000 B |
| One text field | 0.055 ms | 0.2 ms | 867 B | 1,000 B |
| Form of 40 text fields | 1.735 ms | 5.0 ms | 34,804 B | 40,000 B |
| Form of 10 selects | 0.631 ms | 2.0 ms | 17,575 B | 20,000 B |
| Request to a page, its shell and its menu, no block | 1.143 ms | 5.0 ms | 20,198 B | 27,000 B |
| Request to a page with one table block, 25 rows and 3 columns | 2.251 ms | 9.0 ms | 37,663 B | 43,000 B |
| Update of that table block, one request | 1.545 ms | 6.0 ms | 18,287 B | 20,000 B |
| A page change of that table block, one request | 1.646 ms | 6.0 ms | 18,402 B | 20,000 B |
| A sort of that table block, one request | 1.626 ms | 6.0 ms | 18,421 B | 20,000 B |
| Request to that page when its table declares two filters | 2.576 ms | 9.0 ms | 43,048 B | 46,000 B |
| Request to that page when its table has a select with options from a source | 3.477 ms | 9.0 ms | 45,099 B | 48,000 B |
| The filters of that table cleared, one request | 2.028 ms | 6.0 ms | 24,211 B | 25,500 B |
| Request to a page with one display of six values | 1.843 ms | 9.0 ms | 22,917 B | 26,000 B |
| Request to a page of a section with two columns, a display in each | 2.390 ms | 9.0 ms | 24,959 B | 27,500 B |
| Request to a page of three blocks that load apart, drawn without them | 2.679 ms | 9.0 ms | 46,041 B | 50,000 B |
| Request to a page of two tables whose page sizes the person chooses | 3.680 ms | 9.0 ms | 46,308 B | 49,500 B |
| Request to the dashboard of the panel over GitHub | 4.442 ms | 9.0 ms | 56,163 B | 60,000 B |
| That page, the debug plugin named, outside debug mode | 2.347 ms | 9.0 ms | 37,844 B | 43,000 B |
| That update, the debug plugin named, outside debug mode | 1.589 ms | 6.0 ms | 18,316 B | 20,000 B |
| That page, in debug mode, no plugin | 2.579 ms | 9.0 ms | 37,663 B | 43,000 B |
| That page, in debug mode, the debug plugin named | 2.897 ms | 11.0 ms | 55,342 B | 60,000 B |
| That update, in debug mode, no plugin | 1.606 ms | 6.0 ms | 18,287 B | 20,000 B |
| That page, with the support code of the demo | 2.389 ms | 9.0 ms | 38,484 B | 43,000 B |
| That update, in debug mode, the debug plugin named | 1.715 ms | 7.0 ms | 25,918 B | 28,500 B |

What is added to the same thing without it: the debug plugin, and a page change next to a block that is only drawn again. Past its budget, the build fails.

| What is added | Time | Budget |
|---|---|---|
| The debug plugin on a page, in debug mode | +0.318 ms | 2.0 ms |
| The debug plugin on an update, in debug mode | +0.109 ms | 1.0 ms |
| The debug plugin named on a page, outside debug mode | +0.096 ms | 0.5 ms |
| The support code of the demo on a page | +0.138 ms | 0.5 ms |
| A page change, next to the same block only drawn again | +0.101 ms | 0.5 ms |
| The debug plugin named on an update, outside debug mode | +0.044 ms | 0.5 ms |
