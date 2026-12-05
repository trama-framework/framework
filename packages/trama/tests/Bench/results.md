# Rendering

Written by `make bench`. The time is the median of 30 runs on the machine that ran it, with the views already compiled and the opcode cache of PHP on, as in production. The size is the HTML, before compression.

| What is drawn | Time | Budget | Size | Budget |
|---|---|---|---|---|
| Table, 50 rows and 5 columns | 0.400 ms | 2.0 ms | 40,756 B | 50,000 B |
| Table, 100 rows and 5 columns | 0.735 ms | 4.0 ms | 75,259 B | 95,000 B |
| One text field | 0.033 ms | 0.2 ms | 809 B | 1,000 B |
| Form of 40 text fields | 1.098 ms | 5.0 ms | 32,484 B | 40,000 B |
| Form of 10 selects | 0.421 ms | 2.0 ms | 15,625 B | 20,000 B |
| Request to a page, its shell and its menu, no block | 1.139 ms | 5.0 ms | 20,173 B | 27,000 B |
| Request to a page with one table block, 25 rows and 3 columns | 1.963 ms | 9.0 ms | 35,695 B | 43,000 B |
| Update of that table block, one request | 1.271 ms | 6.0 ms | 16,332 B | 20,000 B |
| That page, the debug plugin named, outside debug mode | 2.027 ms | 9.0 ms | 35,876 B | 43,000 B |
| That update, the debug plugin named, outside debug mode | 1.308 ms | 6.0 ms | 16,361 B | 20,000 B |
| That page, in debug mode, no plugin | 2.198 ms | 9.0 ms | 35,695 B | 43,000 B |
| That page, in debug mode, the debug plugin named | 2.556 ms | 11.0 ms | 44,426 B | 50,000 B |
| That update, in debug mode, no plugin | 1.287 ms | 6.0 ms | 16,332 B | 20,000 B |
| That page, with the support code of the demo | 2.042 ms | 9.0 ms | 36,099 B | 43,000 B |
| That update, in debug mode, the debug plugin named | 1.387 ms | 7.0 ms | 22,356 B | 25,000 B |

What the debug plugin adds to the same thing without it. Past its budget, the build fails.

| What is added | Time | Budget |
|---|---|---|
| The debug plugin on a page, in debug mode | +0.358 ms | 2.0 ms |
| The debug plugin on an update, in debug mode | +0.100 ms | 1.0 ms |
| The debug plugin named on a page, outside debug mode | +0.064 ms | 0.5 ms |
| The support code of the demo on a page | +0.079 ms | 0.5 ms |
| The debug plugin named on an update, outside debug mode | +0.037 ms | 0.5 ms |
