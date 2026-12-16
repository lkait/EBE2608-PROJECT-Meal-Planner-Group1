/* ========== Form checks ========== */

// A form with the class "needs-validation" & the attribute "novalidate" gets every field checked.

// Each field & its message sit in their own "mb-3" or "col" div, so Bootstrap shows only that message.

/* ========== Settings ========== */

const BYTES_PER_MB = 1024 * 1024;                         // One megabyte, as PHP counts its upload limit.
const EMAIL_PATTERN = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;       // Text, one @, text, a dot, & text, with no spaces.
const WHOLE_NUMBER_PATTERN = /^-?\d+$/;                   // Digits only, with an optional minus sign.
const DECIMAL_NUMBER_PATTERN = /^-?\d+(\.\d+)?$/;         // Digits, with an optional point & more digits.
const THOUSANDS_PATTERN = /^-?\d{1,3}(,\d{3})+(\.\d+)?$/; // Digits with a comma before each group of 3.
const NUMBER_KEYBOARDS = ["numeric", "decimal"];          // The inputmode of a number in a text field.
const FILE_TYPE_NAMES = {                                 // The name of each allowed file type in messages.
  "image/jpeg": "JPG",
  "image/png": "PNG",
  "image/webp": "WebP"
};

/* ========== Checks on values ========== */

// On call with a typed number, removes its thousands commas: "1,000.5" becomes "1000.5", "1,5" stays.
function removeThousandsCommas(text) {
  return THOUSANDS_PATTERN.test(text) ? text.replace(/,/g, "") : text;
}

// On call with a text, returns it with the first letter in capitals: "title" becomes "Title".
function capitalize(text) {
  return text.charAt(0).toUpperCase() + text.slice(1);
}

// On call with a list of names, joins them in plain English: "JPG, PNG, or WebP".
function joinWithOr(names) {
  if (names.length === 1) {
    return names[0];
  }
  if (names.length === 2) {
    return names[0] + " or " + names[1];
  }
  return names.slice(0, -1).join(", ") + ", or " + names[names.length - 1];
}

// On call with a number as text, returns it with thousands commas for a message: "2000" becomes "2,000".
function formatNumber(text) {
  return Number(text).toLocaleString("en-US", { maximumFractionDigits: 20 });
}

// On call with the field's rules, returns the message for an empty required field.
function getRequiredMessage(rules) {
  let verb = "enter";
  if (rules.type === "file") {
    verb = "choose";
  }
  if (rules.type === "select" || rules.type === "radio") {
    verb = "select";
  }
  if (rules.type === "checkbox") {
    verb = "tick";
  }
  return `Please ${verb} the ${rules.name}.`;
}

// On call with the field's rules, returns the range as words: " from 1 to 9", " of at least 1", or nothing.
function getRangeText(rules) {
  const hasMin = rules.min !== "";
  const hasMax = rules.max !== "";
  if (hasMin && hasMax) {
    return ` from ${formatNumber(rules.min)} to ${formatNumber(rules.max)}`;
  }
  if (hasMin) {
    return ` of at least ${formatNumber(rules.min)}`;
  }
  if (hasMax) {
    return ` of at most ${formatNumber(rules.max)}`;
  }
  return "";
}

// On call with a number as text, counts its decimals without trailing zeros: 2 for "0.01", 3 for "0.0010".
function countDecimals(text) {
  const point = text.indexOf(".");
  if (point === -1) {
    return 0;
  }
  return text.slice(point + 1).replace(/0+$/, "").length;
}

// On call with the field's rules, returns the kind of number as words: "whole number" or "number".
function getNumberKind(rules, isWhole) {
  if (isWhole) {
    return "whole number";
  }
  if (rules.step === "any") {
    return "number";
  }
  const places = countDecimals(rules.step);
  return `number with up to ${places} decimal${places === 1 ? "" : "s"}`;
}

// On call with a typed text & the field's rules, checks the number: Returns a message, or an empty text.
function getNumberMessage(typed, rules) {
  const text = removeThousandsCommas(typed);
  // No step counts as a whole number, like the browser's default step of 1.
  const isWhole = Number.isInteger(Number(rules.step));
  const pattern = isWhole ? WHOLE_NUMBER_PATTERN : DECIMAL_NUMBER_PATTERN;
  const message = `Please enter a ${getNumberKind(rules, isWhole)}${getRangeText(rules)}.`;
  if (!pattern.test(text)) {
    return message;
  }
  // A decimal step like "0.01" allows as many decimals as it has, so 0.125 is stopped & not saved as 0.13.
  if (!isWhole && rules.step !== "any" && countDecimals(text) > countDecimals(rules.step)) {
    return message;
  }
  if (rules.min !== "" && Number(text) < Number(rules.min)) {
    return message;
  }
  if (rules.max !== "" && Number(text) > Number(rules.max)) {
    return message;
  }
  return "";
}

// On call with a typed value & the field's rules, checks it: Returns the first message, or an empty text.
function getTextMessage(value, rules) {
  // A password keeps its spaces, any other text is checked without the spaces around it.
  const text = rules.type === "password" ? value : value.trim();
  if (text === "" && rules.required) {
    return rules.emptyMessage !== "" ? rules.emptyMessage : getRequiredMessage(rules);
  }
  if (text !== "") {
    if (rules.type === "email" && !EMAIL_PATTERN.test(text)) {
      return "Please enter an email address like name@example.com.";
    }
    if (rules.type === "number") {
      const numberMessage = getNumberMessage(text, rules);
      if (numberMessage !== "") {
        return numberMessage;
      }
    }
    if (rules.maxlength !== "" && value.length > Number(rules.maxlength)) {
      return rules.maxMessage !== "" ? rules.maxMessage : `${capitalize(rules.name)} can have up to ${formatNumber(rules.maxlength)} characters.`;
    }
    if (rules.minlength !== "" && value.length < Number(rules.minlength)) {
      return rules.lengthMessage !== "" ? rules.lengthMessage : `Please enter at least ${formatNumber(rules.minlength)} characters.`;
    }
  }
  if (rules.matchValue !== null && value !== rules.matchValue) {
    return rules.matchMessage !== "" ? rules.matchMessage : `Please enter the same ${rules.matchName} again.`;
  }
  return "";
}

// On call with a chosen file & the field's rules, checks it: Returns the first message, or an empty text.
function getFileMessage(file, rules) {
  if (!file) {
    return rules.required ? getRequiredMessage(rules) : "";
  }
  const allowedTypes = rules.accept === "" ? [] : rules.accept.split(",").map((type) => type.trim());
  if (allowedTypes.length > 0 && !allowedTypes.includes(file.type)) {
    const names = allowedTypes.map((type) => FILE_TYPE_NAMES[type] || type);
    return `Please choose a ${joinWithOr(names)} ${rules.name}.`;
  }
  if (rules.maxMb !== "" && file.size > Number(rules.maxMb) * BYTES_PER_MB) {
    return `${capitalize(rules.name)} can be up to ${formatNumber(rules.maxMb)} MB.`;
  }
  return "";
}

/* ========== Reading a field ========== */

// On call with a radio button, returns every radio button of its form with the same name.
function getRadioGroup(field) {
  return Array.from(field.form.elements).filter((element) => element.type === "radio" && element.name === field.name);
}

// On call with a checkbox or radio button & its rules, checks it: Returns a message if none is ticked.
function getChoiceMessage(field, rules) {
  const choices = rules.type === "radio" ? getRadioGroup(field) : [field];
  const isRequired = choices.some((choice) => choice.required);
  const isChosen = choices.some((choice) => choice.checked);
  return isRequired && !isChosen ? getRequiredMessage(rules) : "";
}

// On call with a field & an attribute name, returns the attribute's text, or an empty text if it is missing.
function readAttribute(field, attributeName) {
  const text = field.getAttribute(attributeName);
  return text === null ? "" : text;
}

// On call with a field, returns its name for messages: "data-name", or its name with spaces for underscores.
function getFieldName(field) {
  const name = readAttribute(field, "data-name");
  return name !== "" ? name : field.name.replace(/_/g, " ");
}

// On call with a field & a rule name, returns the rule: "min" on a number field, "data-min" on a text field.
function readNumberRule(field, ruleName) {
  const text = readAttribute(field, ruleName);
  return text !== "" ? text : readAttribute(field, "data-" + ruleName);
}

// On call with a field, returns its type: "select", "number" for text with a number keyboard, or its own.
function getFieldType(field) {
  if (field.tagName === "SELECT") {
    return "select";
  }
  if (field.type === "text" && NUMBER_KEYBOARDS.includes(readAttribute(field, "inputmode"))) {
    return "number";
  }
  return field.type;
}

// On call with a field, returns its rules, read from its HTML5 & "data-" attributes.
function readRules(field) {
  const matchId = readAttribute(field, "data-match");
  const matchField = matchId === "" ? null : document.getElementById(matchId);
  return {
    type: getFieldType(field),
    name: getFieldName(field),
    required: field.hasAttribute("required"),
    minlength: readAttribute(field, "minlength"),
    maxlength: readAttribute(field, "maxlength"),
    min: readNumberRule(field, "min"),
    max: readNumberRule(field, "max"),
    step: readNumberRule(field, "step"),
    accept: readAttribute(field, "accept"),
    maxMb: readAttribute(field, "data-max-mb"),
    matchValue: matchField === null ? null : matchField.value,
    matchName: matchField === null ? "" : getFieldName(matchField),
    emptyMessage: readAttribute(field, "data-empty-message"),     // The page's own message for an empty field, like the server's.
    lengthMessage: readAttribute(field, "data-length-message"),   // The page's own message for a text that is too short, like the password rule.
    maxMessage: readAttribute(field, "data-max-message"),         // The page's own message for a text that is too long, like the step rule.
    matchMessage: readAttribute(field, "data-match-message")      // The page's own message for 2 fields that differ.
  };
}

// On call with a field, reads its rules & value: Returns the field's message, or an empty text.
function getFieldMessage(field) {
  const rules = readRules(field);
  if (rules.type === "checkbox" || rules.type === "radio") {
    return getChoiceMessage(field, rules);
  }
  if (rules.type === "file") {
    return getFileMessage(field.files[0], rules);
  }
  // A number field holding letters reports an empty value, so a text that is not a number is checked instead.
  const value = field.validity.badInput ? "?" : field.value;
  return getTextMessage(value, rules);
}

/* ========== Showing a message ========== */

// On call with a field, returns true for a checkbox or radio button, whose label follows it.
function isChoice(field) {
  return field.type === "checkbox" || field.type === "radio";
}

// On call with a field & its message box's id, adds the id to the field's "aria-describedby", so a screen reader reads the message with the field.
function linkMessage(field, boxId) {
  const linked = readAttribute(field, "aria-describedby");
  if (!linked.split(" ").includes(boxId)) {
    field.setAttribute("aria-describedby", (linked + " " + boxId).trim());
  }
}

// On call with a field & a message, shows or clears it with the warning sign before it: After a choice's label, else after the field.
function showMessage(field, message) {
  const shown = "\u26A0 " + message;   // The warning sign, as the server prints it before every field's message.
  const last = isChoice(field) ? field.parentElement.lastElementChild : field.nextElementSibling;
  const hasBox = last !== null && last.classList.contains("invalid-feedback");
  if (message === "") {
    field.classList.remove("is-invalid");
    if (hasBox) {
      last.textContent = "";
    }
    return;
  }
  field.classList.add("is-invalid");
  if (hasBox) {
    last.textContent = shown;
    return;
  }
  const box = document.createElement("div");
  box.className = "invalid-feedback";
  box.textContent = shown;
  // A field with an id gets a message box with an id too, linked to the field.
  if (field.id !== "") {
    box.id = field.id + "_error";
    linkMessage(field, box.id);
  }
  if (isChoice(field)) {
    field.parentElement.append(box);
    return;
  }
  field.after(box);
}

// On call with a radio button & a message, marks or clears its group: The message goes under the last one.
function showGroupMessage(field, message) {
  const group = getRadioGroup(field);
  for (const radio of group) {
    radio.classList.toggle("is-invalid", message !== "");
  }
  showMessage(group[group.length - 1], message);
}

// On call with a field, checks it & shows the result: Returns the message, or an empty text.
function checkField(field) {
  if (!field.willValidate) {
    return "";
  }
  const message = getFieldMessage(field);
  if (field.type === "radio") {
    showGroupMessage(field, message);
    return message;
  }
  showMessage(field, message);
  return message;
}

// On call with any element, returns true when the element sits in a form that uses these checks.
function isInCheckedForm(element) {
  const form = element.form;
  if (!form) {
    return false;
  }
  return form.classList.contains("needs-validation");
}

/* ========== Events ========== */

// On leaving a field, checks it: Shows its message when it is wrong.
document.addEventListener("focusout", function (event) {
  if (isInCheckedForm(event.target)) {
    checkField(event.target);
  }
});

// On a changed value (a chosen file or option), checks the field: Shows or clears its message.
document.addEventListener("change", function (event) {
  if (isInCheckedForm(event.target)) {
    checkField(event.target);
  }
});

// On typing in a field with a message, checks it again: Clears the message once right, never shows a new one.
document.addEventListener("input", function (event) {
  const field = event.target;
  if (isInCheckedForm(field) && field.classList.contains("is-invalid") && getFieldMessage(field) === "") {
    checkField(field);
  }
});

// On submit of a checked form, checks every field: Stops it & focuses the first wrong field, else sends it.
document.addEventListener("submit", function (event) {
  const form = event.target;
  if (!form.classList.contains("needs-validation")) {
    return;
  }
  let firstWrongField = null;
  for (const field of form.elements) {
    const message = checkField(field);
    if (message !== "" && firstWrongField === null) {
      firstWrongField = field;
    }
  }
  if (firstWrongField !== null) {
    event.preventDefault();
    firstWrongField.focus();
  }
});
