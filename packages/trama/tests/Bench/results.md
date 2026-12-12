# Rendering

Written by `make bench`. The time is the median of 30 runs on the machine that ran it, with the views already compiled and the opcode cache of PHP on, as in production. The size is the HTML, before compression.

| What is drawn | Time | Budget | Size | Budget |
|---|---|---|---|---|
| Table, 50 rows and 5 columns | 0.741 ms | 2.0 ms | 37,216 B | 50,000 B |
| Table, 100 rows and 5 columns | 1.675 ms | 4.0 ms | 71,719 B | 95,000 B |
| Table, 25 rows and 3 columns, with its numbered pages | 0.406 ms | 2.0 ms | 16,564 B | 22,000 B |
| One text field | 0.055 ms | 0.2 ms | 867 B | 1,000 B |
| Form of 40 text fields | 1.732 ms | 5.0 ms | 34,804 B | 40,000 B |
| Form of 10 selects | 0.637 ms | 2.0 ms | 17,575 B | 20,000 B |
| Request to a page, its shell and its menu, no block | 1.171 ms | 5.0 ms | 20,198 B | 27,000 B |
| Request to a page with one table block, 25 rows and 3 columns | 2.425 ms | 9.0 ms | 37,663 B | 43,000 B |
| Update of that table block, one request | 1.667 ms | 6.0 ms | 18,287 B | 20,000 B |
| A page change of that table block, one request | 1.659 ms | 6.0 ms | 18,402 B | 20,000 B |
| A sort of that table block, one request | 1.650 ms | 6.0 ms | 18,421 B | 20,000 B |
| Request to that page when its table declares two filters | 2.587 ms | 9.0 ms | 43,048 B | 46,000 B |
| Request to that page when its table has a select with options from a source | 2.921 ms | 9.0 ms | 45,099 B | 48,000 B |
| The filters of that table cleared, one request | 1.835 ms | 6.0 ms | 24,211 B | 25,500 B |
| Request to a page with one display of six values | 1.817 ms | 9.0 ms | 22,917 B | 26,000 B |
| Request to a page of a section with two columns, a display in each | 2.675 ms | 9.0 ms | 24,959 B | 27,500 B |
| Request to a page of three blocks that load apart, drawn without them | 2.460 ms | 9.0 ms | 46,041 B | 50,000 B |
| Request to a page of two tables whose page sizes the person chooses | 3.423 ms | 9.0 ms | 46,308 B | 49,500 B |
| Request to the dashboard of the panel over GitHub | 4.687 ms | 9.0 ms | 56,606 B | 60,000 B |
| That page, the debug plugin named, outside debug mode | 2.471 ms | 9.0 ms | 37,844 B | 43,000 B |
| That update, the debug plugin named, outside debug mode | 1.667 ms | 6.0 ms | 18,316 B | 20,000 B |
| That page, in debug mode, no plugin | 2.667 ms | 9.0 ms | 37,663 B | 43,000 B |
| That page, in debug mode, the debug plugin named | 3.812 ms | 11.0 ms | 55,342 B | 60,000 B |
| That update, in debug mode, no plugin | 1.606 ms | 6.0 ms | 18,287 B | 20,000 B |
| That page, with the support code of the demo | 2.407 ms | 9.0 ms | 38,484 B | 43,000 B |
| That update, in debug mode, the debug plugin named | 1.726 ms | 7.0 ms | 25,918 B | 28,500 B |

What is added to the same thing without it: the debug plugin, and a page change next to a block that is only drawn again. Past its budget, the build fails.

| What is added | Time | Budget |
|---|---|---|
| The debug plugin on a page, in debug mode | +1.145 ms | 2.0 ms |
| The debug plugin on an update, in debug mode | +0.120 ms | 1.0 ms |
| The debug plugin named on a page, outside debug mode | +0.046 ms | 0.5 ms |
| The support code of the demo on a page | -0.018 ms | 0.5 ms |
| A page change, next to the same block only drawn again | -0.008 ms | 0.5 ms |
| The debug plugin named on an update, outside debug mode | +0.000 ms | 0.5 ms |
