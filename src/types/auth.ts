export interface LoginInput {
  email: string;
  password: string;
}

export interface RegisterInput {
  firstName: string;
  lastName: string;
  email: string;
  phone: string;
  specialty: string;
  registrationNumber: string;
  password: string;
}

export interface AuthSession {
  token: string;
}
