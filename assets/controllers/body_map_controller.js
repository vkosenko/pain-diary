import { Controller } from '@hotwired/stimulus';
import { BodyChart, ViewSide, MUSCLE_GROUPS } from 'body-muscles';

/**
 * Maps the library's muscle IDs (e.g. "biceps-left") to our regions
 * by muscle prefix + side suffix. Everything else is not selectable.
 */
const REGION_PREFIXES = {
    upper_arm: ['biceps', 'triceps'],
    lower_arm: ['forearm', 'elbow', 'hand'],
    upper_leg: ['quads', 'hamstrings', 'adductors', 'hip-flexor'],
    lower_leg: ['tibialis', 'calves', 'knee', 'foot'],
};

const REGION_MUSCLES = buildRegionMuscles(MUSCLE_GROUPS);

const MUSCLE_TO_REGION = Object.fromEntries(
    Object.entries(REGION_MUSCLES).flatMap(([region, ids]) => ids.map((id) => [id, region])),
);

function buildRegionMuscles(groups) {
    const regions = {};
    for (const id of Object.values(groups).flat()) {
        const side = id.match(/-(left|right)$/)?.[1];
        if (!side) {
            continue;
        }
        for (const [part, prefixes] of Object.entries(REGION_PREFIXES)) {
            if (prefixes.some((prefix) => id.startsWith(`${prefix}-`))) {
                (regions[`${part}_${side}`] ??= []).push(id);
            }
        }
    }

    return regions;
}

export default class extends Controller {
    static targets = ['chart', 'row', 'frontButton', 'backButton'];

    connect() {
        this.chart = new BodyChart(this.chartTarget, {
            view: ViewSide.FRONT,
            bodyState: this.buildBodyState(),
            onMuscleClick: (id) => this.toggleRegion(MUSCLE_TO_REGION[id]),
            ariaLabel: 'Body map: click an arm or a leg to select it',
        });
        this.sync();
    }

    disconnect() {
        this.chart?.destroy();
        this.chart = null;
    }

    showFront() {
        this.setView(ViewSide.FRONT);
    }

    showBack() {
        this.setView(ViewSide.BACK);
    }

    setView(view) {
        this.chart.update({ view });
        this.frontButtonTarget.classList.toggle('active', view === ViewSide.FRONT);
        this.backButtonTarget.classList.toggle('active', view === ViewSide.BACK);
    }

    toggleRegion(region) {
        if (!region) {
            return; // only arms and legs are selectable
        }

        const checkbox = this.checkboxIn(this.rowFor(region));
        checkbox.checked = !checkbox.checked;
        this.sync();
    }

    // Called on load, on map clicks and on every checkbox/slider change
    sync() {
        for (const row of this.rowTargets) {
            const selected = this.checkboxIn(row).checked;
            row.classList.toggle('border-primary', selected);
            row.querySelector('[data-intensity]').classList.toggle('d-none', !selected);
            row.querySelector('output').textContent = this.rangeIn(row).value;
        }

        this.chart?.update({ bodyState: this.buildBodyState() });
    }

    buildBodyState() {
        const state = {};
        for (const row of this.rowTargets) {
            if (!this.checkboxIn(row).checked) {
                continue;
            }
            const intensity = Number(this.rangeIn(row).value);
            for (const id of REGION_MUSCLES[row.dataset.region] ?? []) {
                state[id] = { intensity, selected: true };
            }
        }

        return state;
    }

    rowFor(region) {
        return this.rowTargets.find((row) => row.dataset.region === region);
    }

    checkboxIn(row) {
        return row.querySelector('input[type="checkbox"]');
    }

    rangeIn(row) {
        return row.querySelector('input[type="range"]');
    }
}