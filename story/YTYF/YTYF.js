import { fetchData as fetchStory, initGameLinks } from '../storyRender.js';
import { fetchData as fetchLog } from '../logRender.js';

const storyJSON = '../../JSON/YTYF.json';
const storyURL = 'YTYF.html?p=';
const logURL = 'YTYFLog.html';

if (window.location.pathname.includes('Log')) {
    fetchLog(storyJSON, storyURL);
} else {
    initGameLinks(logURL);
    fetchStory(storyJSON, storyURL);
}