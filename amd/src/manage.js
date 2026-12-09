// This file is part of Moodle - http://moodle.org/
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
// along with Moodle.  If not, see <http://www.gnu.org/licenses/>.

/**
 * The manage components screen: every change saves at once and the list redraws.
 *
 * @module      tiny_c4l/manage
 * @copyright   2026 onwards the tiny_c4l contributors
 * @license     http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import $ from 'jquery';
import Ajax from 'core/ajax';
import ModalEvents from 'core/modal_events';
import ModalSaveCancel from 'core/modal_save_cancel';
import Notification from 'core/notification';
import Pending from 'core/pending';
import SortableList from 'core/sortable_list';
import Templates from 'core/templates';
import {eventTypes as inplaceEditableEvents} from 'core/local/inplace_editable/events';
import {get_string as getString, get_strings as getStrings} from 'core/str';

const rootId = 'tiny_c4l-manage';
const categoryLists = '#' + rootId + ' .tiny_c4l-categories';
const componentLists = '#' + rootId + ' .tiny_c4l-components tbody';

/**
 * Draw the list from a web service's answer.
 *
 * @param {Object} response
 * @returns {Promise}
 */
const redraw = response => Templates.renderForPromise('tiny_c4l/manage_list', JSON.parse(response.state))
    .then(({html, js}) => Templates.replaceNodeContents(document.getElementById(rootId), html, js));

/**
 * Draw the list again as the site has it.
 *
 * @returns {Promise}
 */
const refresh = () => Ajax.call([{methodname: 'tiny_c4l_get_manage_state', args: {}}])[0].then(redraw).catch(() => null);

/**
 * Call one of the screen's web services, then redraw the list from its answer.
 *
 * @param {String} method Name of the service, without the tiny_c4l_ prefix.
 * @param {Object} args
 * @returns {Promise}
 */
const save = (method, args) => {
    const pending = new Pending('tiny_c4l/manage:' + method);
    return Ajax.call([{methodname: 'tiny_c4l_' + method, args}])[0]
        .then(redraw)
        .catch(error => {
            // Say what went wrong, then put the list back as the site has it.
            Notification.exception(error);
            return refresh();
        })
        .then(pending.resolve);
};

/**
 * Ask before deleting a category, and where its components should go if it has any.
 *
 * @param {HTMLElement} category
 */
const deleteCategory = async(category) => {
    const id = Number(category.dataset.categoryId);
    const name = category.dataset.categoryName;
    const [title, question, moveLabel, deleteLabel] = await getStrings([
        {key: 'deletenamed', component: 'tiny_c4l', param: name},
        {key: 'deletecategoryconfirm', component: 'tiny_c4l', param: name},
        {key: 'movecomponentsto', component: 'tiny_c4l'},
        {key: 'delete', component: 'core'},
    ]);

    const body = document.createElement('div');
    const text = document.createElement('p');
    text.textContent = question;
    body.append(text);
    let select = null;
    if (category.dataset.hasComponents) {
        const label = document.createElement('label');
        label.textContent = moveLabel;
        label.htmlFor = 'tiny_c4l-deletetarget';
        label.className = 'tiny_c4l-deletetargetlabel';
        select = document.createElement('select');
        select.id = 'tiny_c4l-deletetarget';
        select.className = 'tiny_c4l-select';
        document.querySelectorAll('#' + rootId + ' .tiny_c4l-category').forEach(other => {
            if (other !== category) {
                select.add(new Option(other.dataset.categoryName, other.dataset.categoryId));
            }
        });
        body.append(label, select);
    }

    const modal = await ModalSaveCancel.create({title, body: body.outerHTML, removeOnClose: true});
    modal.setSaveButtonText(deleteLabel);
    modal.getRoot().on(ModalEvents.save, () => {
        const chosen = modal.getRoot()[0].querySelector('#tiny_c4l-deletetarget');
        save('delete_category', {id, targetid: chosen ? Number(chosen.value) : 0});
    });
    modal.show();
};

/**
 * Ask before deleting a custom component.
 *
 * @param {HTMLElement} component
 */
const deleteComponent = async(component) => {
    const name = component.dataset.componentName;
    try {
        await Notification.deleteCancelPromise(
            getString('deletenamed', 'tiny_c4l', name),
            getString('deletecomponentconfirm', 'tiny_c4l', name)
        );
    } catch {
        return;
    }
    save('delete_component', {id: Number(component.dataset.componentId)});
};

/**
 * Set the screen up.
 */
export const init = () => {
    const root = document.getElementById(rootId);
    if (!root || root.dataset.initialised) {
        return;
    }
    root.dataset.initialised = 1;

    root.addEventListener('click', event => {
        const action = event.target.closest('[data-action]');
        if (!action || action.tagName === 'SELECT') {
            return;
        }
        const component = action.closest('.tiny_c4l-component');
        const category = action.closest('.tiny_c4l-category');
        switch (action.dataset.action) {
            case 'hide':
            case 'show':
                save('set_component_visible', {
                    id: Number(component.dataset.componentId),
                    visible: action.dataset.action === 'show',
                });
                break;
            case 'movetocategory':
                event.preventDefault();
                save('move_component', {
                    id: Number(component.dataset.componentId),
                    categoryid: Number(action.dataset.categoryId),
                    beforeid: 0,
                });
                break;
            case 'deletecomponent':
                deleteComponent(component);
                break;
            case 'deletecategory':
                deleteCategory(category);
                break;
        }
    });

    root.addEventListener('change', event => {
        const select = event.target.closest('select[data-action="audience"]');
        if (select) {
            save('set_component_audience', {
                id: Number(select.closest('.tiny_c4l-component').dataset.componentId),
                audience: Number(select.value),
            });
        }
    });

    // A category renamed in place appears under its new name everywhere on the screen.
    document.addEventListener(inplaceEditableEvents.elementUpdated, event => {
        if (root.contains(event.target)) {
            save('get_manage_state', {});
        }
    });

    // Categories: drag the handle, or activate it for the Move dialogue.
    const categories = new SortableList(categoryLists, {
        moveHandlerSelector: '.tiny_c4l-movecategory [data-drag-type=move]',
    });
    categories.getElementName = element => Promise.resolve(element.attr('data-category-name'));
    $(root).on(SortableList.EVENTS.DROP, '.tiny_c4l-category', (event, info) => {
        event.stopPropagation();
        if (info.positionChanged) {
            save('move_category', {
                id: Number(info.element.attr('data-category-id')),
                beforeid: Number(info.targetNextElement.attr('data-category-id') || 0),
            });
        }
    });

    // Components: the same, within a category or across them.
    const components = new SortableList(componentLists, {
        moveHandlerSelector: '.tiny_c4l-movecomponent [data-drag-type=move]',
    });
    components.getElementName = element => Promise.resolve(element.attr('data-component-name'));
    components.getDestinationName = (parentElement, afterElement) => {
        const category = parentElement.closest('.tiny_c4l-category').attr('data-category-name');
        if (!afterElement.length) {
            return getString('movetotopof', 'tiny_c4l', category);
        }
        if (afterElement.attr('data-component-name')) {
            return getString('movecontentafter', 'core', afterElement.attr('data-component-name'));
        }
        // The "no components" row is not a place.
        return Promise.resolve('');
    };
    $(root).on(SortableList.EVENTS.DROP, '.tiny_c4l-component', (event, info) => {
        event.stopPropagation();
        if (info.positionChanged) {
            const next = info.targetNextElement.attr('data-component-id');
            save('move_component', {
                id: Number(info.element.attr('data-component-id')),
                categoryid: Number(info.targetList.closest('.tiny_c4l-category').attr('data-category-id')),
                beforeid: Number(next || 0),
            });
        }
    });
};
