// Lets Node run the AMD sources as they are: maps the Moodle module names to the files of the theme.
import {register} from 'node:module';

register('./a11y_loader.mjs', import.meta.url);
