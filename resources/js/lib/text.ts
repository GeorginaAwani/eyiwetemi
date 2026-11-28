/** The word for a count: `one` for 1, otherwise `many` ("chapter", "chapters"). */
export const pluralWord = (n: number, one: string, many = one + 's') => (n === 1 ? one : many);

/** A count with its word: "1 chapter", "3 chapters". */
export const plural = (n: number, one: string, many = one + 's') => `${n} ${pluralWord(n, one, many)}`;
