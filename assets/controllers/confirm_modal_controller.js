import { Controller } from '@hotwired/stimulus';
import { Modal } from 'bootstrap';

/**
 * Intercepts a form submit, asks for confirmation in a Bootstrap modal
 * and submits the original form only after the user confirms.
 */
export default class extends Controller {
    static targets = ['modal', 'message'];

    connect() {
        this.modal = Modal.getOrCreateInstance(this.modalTarget);
    }

    disconnect() {
        this.modal?.dispose();
    }

    ask(event) {
        event.preventDefault();
        this.pendingForm = event.target;
        this.messageTarget.textContent = event.params.message ?? 'Are you sure?';
        this.modal.show();
    }

    confirm() {
        this.modal.hide();
        // form.submit() does not fire the submit event again, so no loop
        this.pendingForm?.submit();
        this.pendingForm = null;
    }
}