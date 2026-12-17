/* ========== Recipe quantities: the ingredients follow Adjust Servings ========== */

// The Recipe page's ingredient table holds the recipe's own servings as "data-recipe-servings" & the id of the Adjust Servings field as "data-servings-field". Each quantity is a span with "data-quantity", the saved number as text. Nothing is saved: only the numbers on the page change. Without this script, the recipe's own quantities stay.

const ingredientTable = document.getElementById("ingredients");   // Null for a recipe without ingredients.
const servingsField = ingredientTable === null ? null : document.getElementById(ingredientTable.dataset.servingsField);

if (ingredientTable !== null && servingsField !== null) {
  const recipeServings = Number(ingredientTable.dataset.recipeServings);
  const servesLine = document.getElementById("ingredients-serves");   // The "Serves N" line over the table.

  // On call with a saved quantity & the servings, returns the quantity for those servings as text: Rounded to 2 decimals without zeros at the end (1.50 as 1.5), or to 3 decimals when 2 would show 0. The recipe's own servings give the saved text back.
  function scaledQuantity(saved, servings) {
    if (servings === recipeServings) {
      return saved;
    }
    const amount = (Number(saved) * servings) / recipeServings;
    const text = amount.toFixed(2);
    return String(Number(text) === 0 ? Number(amount.toFixed(3)) : Number(text));
  }

  // On every change of the field, writes the quantities for its servings: Servings that are not a whole number from 1 to 255 written as digits (what the server accepts) show the recipe's own quantities. A quantity that is not a number stays as it is.
  function showQuantities() {
    const typed = Number(servingsField.value);
    const isValid = /^\d+$/.test(servingsField.value) && typed >= 1 && typed <= 255;   // Digits only, so "1e2" & " 5" are refused like the server refuses them.
    const servings = isValid ? typed : recipeServings;
    for (const quantity of ingredientTable.querySelectorAll("[data-quantity]")) {
      const saved = quantity.dataset.quantity;
      if (saved !== "" && !Number.isNaN(Number(saved))) {
        quantity.textContent = scaledQuantity(saved, servings);
      }
    }
    servesLine.textContent = servings;
  }

  servingsField.addEventListener("input", showQuantities);
  showQuantities();   // A page opened with adjusted servings (from a meal's link) shows the scaled quantities at once.
}
