export interface PaginationMeta {
  currentPage: number;
  lastPage: number;
  perPage: number;
  total: number;
  from: number;
  to: number;
}

export interface Paginated<T> {
  data: T[];
  meta: PaginationMeta;
}

export type FieldErrors = Record<string, string>;

export interface ActionSuccess<T = undefined> {
  ok: true;
  message: string;
  data?: T;
}

export interface ActionFailure {
  ok: false;
  message: string;
  fieldErrors: FieldErrors;
  status?: number;
}

export type ActionResult<T = undefined> = ActionSuccess<T> | ActionFailure;
