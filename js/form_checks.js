/* ========== Form checks ========== */

// A form uses this file when it has the class "needs-validation" & the attribute "novalidate": every field in it is then checked.

// Each field sits with its message in its own wrapper (a "mb-3" or "col" div), because Bootstrap shows every message that follows a wrong field in the same wrapper.

/* ========== Settings ========== */

const BYTES_PER_MB = 1024 * 1024;                                // One megabyte, counted as PHP counts its upload limit.
const EMAIL_PATTERN = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;              // Some text, one @, some text, a dot, & some text, with no spaces.
const WHOLE_NUMBER_PATTERN = /^-?\d+$/;                          // Digits only, with an optional minus sign.
const DECIMAL_NUMBER_PATTERN = /^-?\d+(\.\d+)?$/;                // Digits with an optional decimal point & more digits.
const FILE_TYPE_NAMES = {                                        // The name shown in a message for each allowed file type.
  "image/jpeg": "JPG",
  "image/png": "PNG",
  "image/webp": "WebP"
};

/* ========== Checks on values ========== */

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

// On call with the field's rules, returns the range of a number as words: " of at least 1", " of at most 9", " from 1 to 9", or nothing.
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

// On call with the field's rules, returns the number as words: "whole number", "number with up to 2 decimals", or "number" for step "any".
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

// On call with a typed text & the field's rules, checks the number: Returns a message for a wrong number, or an empty text.
function getNumberMessage(text, rules) {
  // No step (empty text) counts as 0, a whole number, like the browser's own default step of 1; step "any" allows any decimals.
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

// On call with a typed value & the field's rules, checks the value in order: Returns the first message that applies, or an empty text when the value is fine.
function getTextMessage(value, rules) {
  // A password keeps its spaces, any other text is checked without the spaces around it.
  const text = rules.type === "password" ? value : value.trim();
  if (text === "" && rules.required) {
    return getRequiredMessage(rules);
  }
  if (text !== "") {
    if (rules.type === "email" && !EMAIL_PATTERN.test(text)) {
      return "Please enter an email address, like name@example.com.";
    }
    if (rules.type === "number") {
      const numberMessage = getNumberMessage(text, rules);
      if (numberMessage !== "") {
        return numberMessage;
      }
    }
    if (rules.maxlength !== "" && value.length > Number(rules.maxlength)) {
      return `${capitalize(rules.name)} can have up to ${formatNumber(rules.maxlength)} characters.`;
    }
    if (rules.minlength !== "" && value.length < Number(rules.minlength)) {
      return `Please enter at least ${formatNumber(rules.minlength)} characters.`;
    }
  }
  if (rules.matchValue !== null && value !== rules.matchValue) {
    return `Please enter the same ${rules.matchName} again.`;
  }
  return "";
}

// On call with a chosen file (or nothing) & the field's rules, checks the file: Returns the first message that applies, or an empty text.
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

// On call with a checkbox or radio button & its rules, checks the choice: Returns a message when a required one is not ticked.
function getChoiceMessage(field, rules) {
  const choices = rules.type === "radio" ? getRadioGroup(field) : [field];
  const isRequired = choices.some((choice) => choice.required);
  const isChosen = choices.some((choice) => choice.checked);
  return isRequired && !isChosen ? getRequiredMessage(rules) : "";
}

// On call with a field & an attribute name, returns the attribute's text, or an empty text when the field has no such attribute.
function readAttribute(field, attributeName) {
  const text = field.getAttribute(attributeName);
  return text === null ? "" : text;
}

// On call with a field, returns the name used in its messages: the "data-name" text, or the field's name with spaces in place of underscores.
function getFieldName(field) {
  const name = readAttribute(field, "data-name");
  return name !== "" ? name : field.name.replace(/_/g, " ");
}

// On call with a field, returns its rules: the HTML5 attributes plus "data-name", "data-match" (the id of the field it must equal), & "data-max-mb" (a file's size limit).
function readRules(field) {
  const matchId = readAttribute(field, "data-match");
  const matchField = matchId === "" ? null : document.getElementById(matchId);
  return {
    type: field.tagName === "SELECT" ? "select" : field.type,
    name: getFieldName(field),
    required: field.hasAttribute("required"),
    minlength: readAttribute(field, "minlength"),
    maxlength: readAttribute(field, "maxlength"),
    min: readAttribute(field, "min"),
    max: readAttribute(field, "max"),
    step: readAttribute(field, "step"),
    accept: readAttribute(field, "accept"),
    maxMb: readAttribute(field, "data-max-mb"),
    matchValue: matchField === null ? null : matchField.value,
    matchName: matchField === null ? "" : getFieldName(matchField)
  };
}

// On call with a field, reads its rules & its value: Returns the message for the field, or an empty text when the field is fine.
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

// On call with a field & a message, shows or clears the message box: After the label of a choice, else after the field.
function showMessage(field, message) {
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
    last.textContent = message;
    return;
  }
  const box = document.createElement("div");
  box.className = "invalid-feedback";
  box.textContent = message;
  if (isChoice(field)) {
    field.parentElement.append(box);
    return;
  }
  field.after(box);
}

// On call with a radio button & a message, marks or clears every button of its group: The message shows under the last one.
function showGroupMessage(field, message) {
  const group = getRadioGroup(field);
  for (const radio of group) {
    radio.classList.toggle("is-invalid", message !== "");
  }
  showMessage(group[group.length - 1], message);
}

// On call with a field, checks it & shows the result: Returns the message, or an empty text for a field that is fine or is not checked (hidden, disabled, or a button).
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

// On typing in a field that shows a message, checks it again: Clears the message once right, never shows a new one.
document.addEventListener("input", function (event) {
  const field = event.target;
  if (isInCheckedForm(field) && field.classList.contains("is-invalid") && getFieldMessage(field) === "") {
    checkField(field);
  }
});

// On submit of a form that uses these checks, checks every field: Stops the submit & puts the cursor in the first wrong field when any is wrong, otherwise lets the form go.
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
