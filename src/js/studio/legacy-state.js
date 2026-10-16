import { template, options, clone } from "./legacy-data.js";
export function defaultDesign() {
    return {
        templateId: template.id,
        configurationVersion: template.configurationVersion,
        name: "My " + template.name,
        size: null,
        quantity: 1,
        selections: template.components.map((c) => ({
            componentId: c.id,
            colorOptionId: c.id * 1000 + 101,
            finishOptionId: c.id * 1000 + 201,
        })),
    };
}
export function validateAppearance(config) {
    const errors = [];
    if (
        !config ||
        config.templateId !== template.id ||
        config.configurationVersion !== template.configurationVersion
    )
        return [
            "This saved design uses an unavailable template version. Review it before resetting to the current options.",
        ];
    if (
        !Array.isArray(config.selections) ||
        config.selections.length !== template.components.length
    )
        return [
            "Some component selections are missing or no longer supported. Reset the design to use the current options.",
        ];
    for (const c of template.components) {
        const rows = config.selections.filter((s) => s?.componentId === c.id);
        if (rows.length !== 1) {
            errors.push(c.name + ": choose one complete set of options.");
            continue;
        }
        const s = rows[0];
        for (const [key, kind] of [
            ["colorOptionId", "color"],
            ["finishOptionId", "finish"],
        ]) {
            if (
                !options.some(
                    (o) =>
                        o.id === s[key] && o.componentId === c.id && o.kind === kind && o.enabled,
                )
            )
                errors.push(
                    c.name + ": a saved " + kind + " is no longer available. Choose a replacement.",
                );
        }
    }
    return errors;
}
export function validateDesign(config, { forCart = false } = {}) {
    const errors = validateAppearance(config);
    if (errors.length) return errors;
    if (config.size !== null && !template.sizes.some((s) => s.enabled && s.value === config.size))
        errors.push("The selected size is unavailable. Choose another size.");
    if (forCart && config.size === null)
        errors.push("Select a size before adding this design to your cart.");
    if (
        !Number.isInteger(config.quantity) ||
        config.quantity < 1 ||
        config.quantity > template.maxQuantity
    )
        errors.push("Choose a quantity from 1 to " + template.maxQuantity + ".");
    if (typeof config.name !== "string" || !config.name.trim() || config.name.length > 80)
        errors.push("Give your design a name of 1 to 80 characters.");
    return errors;
}
export function selectOption(config, componentId, kind, optionId) {
    const option = options.find(
        (o) => o.id === optionId && o.componentId === componentId && o.kind === kind && o.enabled,
    );
    if (!option) throw Error("This option is unavailable for that component.");
    const next = clone(config),
        row = next.selections.find((s) => s.componentId === componentId);
    if (!row)
        throw Error("The saved component is no longer supported. Reset to the current options.");
    row[kind === "color" ? "colorOptionId" : "finishOptionId"] = optionId;
    return next;
}

// Earlier drafts used a colliding *100 ID scheme. Resolve only exact known mappings,
// using component AND option kind; never guess at removed or unknown choices.
export function recoverLegacyOptions(config) {
    const recovered = clone(config);
    let migrated = false;
    if (
        !recovered ||
        recovered.templateId !== template.id ||
        recovered.configurationVersion !== 1 ||
        !Array.isArray(recovered.selections)
    )
        return { config: recovered, migrated };
    recovered.selections = recovered.selections.map((selection) => {
        if (!selection || !template.components.some((c) => c.id === selection.componentId))
            return selection;
        const row = { ...selection };
        for (const [key, kind] of [
            ["colorOptionId", "color"],
            ["finishOptionId", "finish"],
        ]) {
            if (
                options.some(
                    (o) =>
                        o.id === row[key] &&
                        o.componentId === row.componentId &&
                        o.kind === kind &&
                        o.enabled,
                )
            )
                continue;
            const offset = row[key] - row.componentId * 100;
            const legacy =
                Number.isInteger(row[key]) &&
                (kind === "color"
                    ? offset >= 101 && offset <= 105
                    : offset === 201 || offset === 202);
            const match =
                legacy &&
                options.find(
                    (o) =>
                        o.id === row.componentId * 1000 + offset &&
                        o.componentId === row.componentId &&
                        o.kind === kind &&
                        o.enabled,
                );
            if (match) {
                row[key] = match.id;
                migrated = true;
            }
        }
        return row;
    });
    return { config: recovered, migrated };
}
