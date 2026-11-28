import {readFileSync, writeFileSync} from 'node:fs';
import {compileComparison} from './report_aggregation.mjs';

const [, , input, output] = process.argv;
const {rows, params, targets} = JSON.parse(readFileSync(input, 'utf8'));
try {
  writeFileSync(output, JSON.stringify({payload: compileComparison(rows, params, targets)}));
} catch (error) {
  // Invalid ranges, stale results and missing months are expected user errors.
  writeFileSync(output, JSON.stringify({error: error.message}));
}
