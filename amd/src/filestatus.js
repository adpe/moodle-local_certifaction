// This file is part of Moodle - https://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <https://www.gnu.org/licenses/>.

/**
 * Adds a Certifaction blockchain status badge - and an on-demand verification
 * details panel - next to each submitted file.
 *
 * @module      local_certifaction/filestatus
 * @copyright   2026 Adrian Perez <me@adrianperez.me>
 * @license     https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import {call as fetchMany} from 'core/ajax';
import {get_strings as getStrings} from 'core/str';
import Templates from 'core/templates';
import Notification from 'core/notification';

const SELECTORS = {
    fileWrapper: '.fileuploadsubmission',
    badge: '.local-certifaction-badge',
};

// Pluginfile URL fragment that carries the submission id (file area item id).
const ITEMID_REGEX = /\/assignsubmission_file\/submission_files\/(\d+)\//;

/**
 * Build the lookup key for a submission file.
 *
 * @param {(Number|String)} itemid The submission id.
 * @param {String} filename The file name.
 * @returns {String}
 */
const fileKey = (itemid, filename) => `${itemid}/${filename}`;

/**
 * Add a "Details" toggle that lazily loads and shows the verification panel.
 *
 * @param {Element} wrapper The file row wrapper element.
 * @param {Element} after The element to insert the toggle after (the badge).
 * @param {Number} cmid The assignment course module id.
 * @param {Number} itemid The submission id.
 * @param {String} filename The file name.
 * @param {String} detailsLabel The localised toggle label.
 */
const addDetailsToggle = (wrapper, after, cmid, itemid, filename, detailsLabel) => {
    const toggle = document.createElement('button');
    toggle.type = 'button';
    toggle.className = 'local-certifaction-details btn btn-link btn-sm p-0 ms-2 ml-2 align-baseline';

    const label = document.createElement('span');
    label.textContent = detailsLabel;
    const icon = document.createElement('i');
    icon.setAttribute('aria-hidden', 'true');
    toggle.append(label, icon);
    after.insertAdjacentElement('afterend', toggle);

    let panel = null;
    let loaded = false;

    const setExpanded = (expanded) => {
        toggle.setAttribute('aria-expanded', expanded ? 'true' : 'false');
        icon.className = (expanded ? 'fa fa-chevron-up' : 'fa fa-chevron-down') + ' ms-1 ml-1';
    };
    setExpanded(false);

    toggle.addEventListener('click', async() => {
        // Toggle visibility once the panel exists.
        if (panel) {
            const hidden = panel.classList.toggle('d-none');
            setExpanded(!hidden);
            return;
        }

        // The submission files are a YUI2 TreeView: each file is a node wrapped in a `.ygtvitem`
        // div whose content sits inside a table cell. Insert the panel after the whole node so it
        // drops into normal flow below this file (and above the next one), instead of overlapping
        // the YUI-managed table cell or appearing after the entire tree.
        panel = document.createElement('div');
        panel.className = 'local-certifaction-panel';
        const node = wrapper.closest('.ygtvitem') || wrapper.parentElement || wrapper;
        node.insertAdjacentElement('afterend', panel);
        setExpanded(true);

        if (loaded) {
            return;
        }
        loaded = true;
        try {
            const data = await fetchMany([{
                methodname: 'local_certifaction_get_file_verification',
                args: {cmid, itemid: parseInt(itemid, 10), filename},
            }])[0];
            const {html, js} = await Templates.renderForPromise('local_certifaction/verification', data);
            Templates.replaceNodeContents(panel, html, js);

            // Allow the panel to be closed from within.
            const closeButton = panel.querySelector('.local-certifaction-close');
            if (closeButton) {
                closeButton.addEventListener('click', () => {
                    panel.classList.add('d-none');
                    setExpanded(false);
                });
            }
        } catch (error) {
            Notification.exception(error);
        }
    });
};

/**
 * Initialise the per-file status badges and details toggles.
 *
 * Works on both the student submission status page and the teacher grading table,
 * where each row is a different learner. Files are matched by submission id + name.
 *
 * @param {Number} cmid The assignment course module id.
 */
export const init = async(cmid) => {
    const wrappers = document.querySelectorAll(SELECTORS.fileWrapper);
    if (!wrappers.length) {
        return;
    }

    try {
        const response = await fetchMany([{
            methodname: 'local_certifaction_get_submission_status',
            args: {cmid},
        }])[0];

        if (!response || !response.files || !response.files.length) {
            return;
        }

        // Build a "submissionid/filename" -> certified lookup.
        const statuses = new Map();
        response.files.forEach((file) => statuses.set(fileKey(file.itemid, file.filename), file.certified));

        const [certifiedLabel, pendingLabel, detailsLabel] = await getStrings([
            {key: 'statuscertified', component: 'local_certifaction'},
            {key: 'statuspending', component: 'local_certifaction'},
            {key: 'detailslabel', component: 'local_certifaction'},
        ]);

        wrappers.forEach((wrapper) => {
            const link = wrapper.querySelector('a');
            if (!link || wrapper.querySelector(SELECTORS.badge)) {
                return;
            }
            // Decode first so it also matches when slash arguments are disabled (encoded slashes).
            const href = decodeURIComponent(link.getAttribute('href') || '');
            const match = ITEMID_REGEX.exec(href);
            if (!match) {
                return;
            }
            const itemid = match[1];
            const filename = link.textContent.trim();
            if (!statuses.has(fileKey(itemid, filename))) {
                return;
            }

            const certified = statuses.get(fileKey(itemid, filename));
            const badge = document.createElement('span');
            badge.className = 'local-certifaction-badge badge ms-2 ml-2 '
                + (certified ? 'bg-success' : 'bg-secondary') + ' text-white';
            badge.textContent = certified ? certifiedLabel : pendingLabel;
            link.insertAdjacentElement('afterend', badge);

            // Only registered files have verification details to show.
            if (certified) {
                addDetailsToggle(wrapper, badge, cmid, itemid, filename, detailsLabel);
            }
        });
    } catch (error) {
        Notification.exception(error);
    }
};
