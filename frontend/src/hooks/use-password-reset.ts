import { useMutation } from '@tanstack/react-query'
import { passwordResetApi, type ResetPasswordInput } from '#/lib/auth'

export function useForgotPassword() {
  return useMutation({ mutationFn: (email: string) => passwordResetApi.forgot(email) })
}

export function useResetPassword() {
  return useMutation({ mutationFn: (input: ResetPasswordInput) => passwordResetApi.reset(input) })
}
